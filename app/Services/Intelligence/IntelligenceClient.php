<?php

declare(strict_types=1);

namespace App\Services\Intelligence;

use App\Actions\Ai\RecordAiKeyStatus;
use App\Enums\Ai\AiKeyProblem;
use App\Enums\Intelligence\Ability;
use App\Exceptions\Ai\AiKeyException;
use App\Exceptions\Intelligence\IntelligenceException;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Ai\WorkspaceAi;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Laravel's only way into the Intelligence service (contract v1).
 *
 * The workspace is always the user's current workspace, resolved by Laravel. Each call checks
 * the workspace policy again and signs an assertion carrying only the ability that call needs,
 * so a bug in one controller cannot borrow another call's rights. Request bodies are built
 * here, field by field, matching services/intelligence/contracts/fixtures.
 */
class IntelligenceClient
{
    /** Carries the workspace's own AI key to the service (`src/gateway/workspace-key.ts`). */
    public const string CREDENTIAL_HEADER = 'X-AI-Credential';

    public function __construct(private AssertionSigner $signer) {}

    public static function enabled(): bool
    {
        return (bool) config('intelligence.enabled');
    }

    /** @return list<array<string, mixed>> */
    public function brands(User $user, Workspace $workspace): array
    {
        return $this->send('GET', '/v1/brands', Ability::BrandRead, $user, $workspace);
    }

    /** @return array<string, mixed> */
    public function brand(User $user, Workspace $workspace, string $brandId): array
    {
        return $this->send('GET', "/v1/brands/{$brandId}", Ability::BrandRead, $user, $workspace);
    }

    /**
     * @param  array{name: string, description?: string|null}  $data
     * @return array<string, mixed>
     */
    public function createBrand(User $user, Workspace $workspace, array $data): array
    {
        return $this->send('POST', '/v1/brands', Ability::BrandWrite, $user, $workspace, [
            'name' => data_get($data, 'name'),
            'description' => (string) data_get($data, 'description', ''),
        ]);
    }

    /**
     * @param  array{name?: string, description?: string|null, status?: string}  $data
     * @return array<string, mixed>
     */
    public function updateBrand(User $user, Workspace $workspace, string $brandId, array $data): array
    {
        $body = array_filter([
            'name' => data_get($data, 'name'),
            'description' => array_key_exists('description', $data) ? (string) data_get($data, 'description') : null,
            'status' => data_get($data, 'status'),
        ], fn (mixed $value): bool => $value !== null);

        return $this->send('PATCH', "/v1/brands/{$brandId}", Ability::BrandWrite, $user, $workspace, $body);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createEntry(User $user, Workspace $workspace, string $brandId, array $data): array
    {
        return $this->send('POST', "/v1/brands/{$brandId}/entries", Ability::BrandWrite, $user, $workspace, [
            'kind' => data_get($data, 'kind'),
            ...$this->entryFields($data),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function reviseEntry(User $user, Workspace $workspace, string $brandId, string $entryId, array $data): array
    {
        return $this->send('POST', "/v1/brands/{$brandId}/entries/{$entryId}/versions", Ability::BrandWrite, $user, $workspace, [
            ...$this->entryFields($data),
            'expected_version' => (int) data_get($data, 'expected_version'),
            'change_reason' => data_get($data, 'change_reason'),
            'is_correction' => (bool) data_get($data, 'is_correction', false),
        ]);
    }

    /**
     * @param  array{status: string, expected_version: int, change_reason?: string|null}  $data
     * @return array<string, mixed>
     */
    public function changeEntryStatus(User $user, Workspace $workspace, string $brandId, string $entryId, array $data): array
    {
        return $this->send('POST', "/v1/brands/{$brandId}/entries/{$entryId}/status", Ability::BrandWrite, $user, $workspace, [
            'status' => data_get($data, 'status'),
            'expected_version' => (int) data_get($data, 'expected_version'),
            'change_reason' => data_get($data, 'change_reason'),
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function entryHistory(User $user, Workspace $workspace, string $brandId, string $entryId): array
    {
        return $this->send('GET', "/v1/brands/{$brandId}/entries/{$entryId}/history", Ability::BrandRead, $user, $workspace);
    }

    /** @return array{versions: list<array<string, mixed>>, events: list<array<string, mixed>>} */
    public function brandChanges(User $user, Workspace $workspace, string $brandId): array
    {
        return $this->send('GET', "/v1/brands/{$brandId}/changes", Ability::BrandRead, $user, $workspace);
    }

    /** @return list<array<string, mixed>> */
    public function generations(User $user, Workspace $workspace, string $brandId): array
    {
        return $this->send('GET', "/v1/brands/{$brandId}/generations", Ability::BrandRead, $user, $workspace);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function generateDraft(User $user, Workspace $workspace, string $brandId, array $data): array
    {
        return $this->onWorkspaceKey($workspace, fn (array $headers): array => $this->send('POST', '/v1/generations', Ability::DraftGenerate, $user, $workspace, [
            'brand_id' => $brandId,
            'idempotency_key' => data_get($data, 'request_key'),
            'objective' => data_get($data, 'objective'),
            'pillar_entry_id' => data_get($data, 'pillar_entry_id'),
            'topic' => data_get($data, 'topic'),
            'instructions' => (string) data_get($data, 'instructions', ''),
            'platform' => data_get($data, 'platform'),
            'length' => data_get($data, 'length'),
            'framework' => data_get($data, 'framework'),
            'source' => self::sourcePost(data_get($data, 'source')),
            'mode' => data_get($data, 'mode'),
            'take' => (string) data_get($data, 'take', ''),
            'angle' => (string) data_get($data, 'angle', ''),
        ], $headers));
    }

    /**
     * Why a source post works and 3 to 5 angles the brand could take on it (Create > Remix).
     * Recorded and budgeted by the service like a draft.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function suggestAngles(User $user, Workspace $workspace, string $brandId, array $data): array
    {
        return $this->onWorkspaceKey($workspace, fn (array $headers): array => $this->send('POST', '/v1/angles', Ability::DraftGenerate, $user, $workspace, [
            'brand_id' => $brandId,
            'idempotency_key' => data_get($data, 'request_key'),
            'source' => self::sourcePost(data_get($data, 'source')),
            'platform' => data_get($data, 'platform'),
        ], $headers));
    }

    /**
     * Deletes everything the service keeps for a workspace that was deleted. A system call: the
     * workspace (and maybe the user who deleted it) is already gone, so no policy is checked;
     * only `PurgeIntelligenceWorkspace` calls it.
     *
     * @throws IntelligenceException when the service cannot be reached or refuses
     */
    public function purgeWorkspace(string $userId, string $workspaceId): void
    {
        $requestId = (string) Str::uuid();

        try {
            $response = Http::baseUrl((string) config('intelligence.url'))
                ->withToken($this->signer->signFor($userId, $workspaceId, [Ability::WorkspacePurge]))
                ->withHeaders(['X-Request-Id' => $requestId])
                ->acceptJson()
                ->connectTimeout((int) config('intelligence.connect_timeout'))
                ->timeout((int) config('intelligence.timeout'))
                ->delete('/v1/workspace');
        } catch (ConnectionException $exception) {
            throw IntelligenceException::unavailable($requestId, $exception);
        }

        if ($response->failed()) {
            throw new IntelligenceException(
                (string) data_get($response->json(), 'error.code', 'internal_error'),
                (string) data_get($response->json(), 'error.message', 'The Brand Brain service refused the purge.'),
                $response->status(),
                [],
                $requestId,
            );
        }
    }

    /**
     * Runs a generation on the workspace's own AI key (Settings > AI), sent in the
     * `X-AI-Credential` header, and reads a failure the service blames on the key into the
     * problem the user is told about. Without a key the service's own providers serve it, or,
     * when keys are required, nothing is sent.
     *
     * @param  Closure(array<string, string>): array<string, mixed>  $call
     * @return array<string, mixed>
     */
    private function onWorkspaceKey(Workspace $workspace, Closure $call): array
    {
        $key = WorkspaceAi::activeKey($workspace);

        if ($key === null) {
            return $call([]);
        }

        $headers = [self::CREDENTIAL_HEADER => base64_encode((string) json_encode(WorkspaceAi::credentialFor($key)))];

        try {
            $result = $call($headers);
        } catch (IntelligenceException $exception) {
            $problem = self::keyProblem($exception);

            if ($problem === null) {
                throw $exception;
            }

            WorkspaceAi::recordProblem($key, $problem, $exception->getMessage());

            throw new AiKeyException($problem, $key->provider, $exception);
        }

        RecordAiKeyStatus::worked($key);

        return $result;
    }

    /** The problem behind a failed run, from the provider error the service recorded. */
    private static function keyProblem(IntelligenceException $exception): ?AiKeyProblem
    {
        $reason = (string) data_get($exception->details, 'reason', '');

        return match ($reason) {
            'provider_key_rejected' => AiKeyProblem::Rejected,
            'provider_out_of_credits', 'provider_insufficient_credits' => AiKeyProblem::OutOfCredits,
            'provider_rate_limited', 'provider_rate_limit_exceeded' => AiKeyProblem::RateLimited,
            'provider_model_unavailable' => AiKeyProblem::ModelUnavailable,
            'provider_unavailable', 'provider_timeout', 'deadline_exceeded' => AiKeyProblem::Unavailable,
            default => null,
        };
    }

    /**
     * The source post as the service's contract takes it, or null without one.
     *
     * @param  array<string, mixed>|null  $source
     * @return array<string, mixed>|null
     */
    private static function sourcePost(?array $source): ?array
    {
        if (blank($source)) {
            return null;
        }

        return [
            'network' => data_get($source, 'network'),
            'url' => data_get($source, 'url'),
            'author_name' => (string) data_get($source, 'author_name', ''),
            'author_handle' => (string) data_get($source, 'author_handle', ''),
            'text' => data_get($source, 'text'),
            'media_notes' => (string) data_get($source, 'media_notes', ''),
        ];
    }

    /**
     * The brand's context as a model outside the service may see it (Claude through MCP): the
     * service applies the same selection as generation, so private entries never leave.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function brandContext(User $user, Workspace $workspace, string $brandId, array $data): array
    {
        return $this->send('POST', "/v1/brands/{$brandId}/context", Ability::ContextExport, $user, $workspace, [
            'topic' => (string) data_get($data, 'topic', ''),
            'instructions' => (string) data_get($data, 'instructions', ''),
            'objective' => data_get($data, 'objective'),
            'pillar_entry_id' => data_get($data, 'pillar_entry_id'),
            'platform' => data_get($data, 'platform', 'generic'),
        ]);
    }

    /** @return array<string, mixed> */
    public function usage(User $user, Workspace $workspace): array
    {
        return $this->send('GET', '/v1/usage', Ability::BrandRead, $user, $workspace);
    }

    /**
     * @param  array{monthly_cost_limit_micros: int, monthly_request_limit: int, per_minute_request_limit: int}  $data
     * @return array<string, mixed>
     */
    public function updateBudget(User $user, Workspace $workspace, array $data): array
    {
        return $this->send('PUT', '/v1/usage/budget', Ability::BudgetManage, $user, $workspace, [
            'monthly_cost_limit_micros' => (int) data_get($data, 'monthly_cost_limit_micros'),
            'monthly_request_limit' => (int) data_get($data, 'monthly_request_limit'),
            'per_minute_request_limit' => (int) data_get($data, 'per_minute_request_limit'),
        ]);
    }

    /**
     * The fields every entry version carries. Terms are trimmed and de-duplicated; empty
     * attributes are left out, so the service stores exactly what the admin entered.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function entryFields(array $data): array
    {
        $attributes = array_filter([
            'terms' => $this->terms(data_get($data, 'terms')),
            'platform' => data_get($data, 'platform'),
            'source_url' => data_get($data, 'source_url'),
        ], fn (mixed $value): bool => filled($value));

        return [
            'title' => data_get($data, 'title'),
            'body' => (string) data_get($data, 'body', ''),
            'attributes' => (object) $attributes,
            'verification' => data_get($data, 'verification'),
            'sensitivity' => data_get($data, 'sensitivity'),
            'source_reference' => data_get($data, 'source_reference'),
        ];
    }

    /**
     * @return list<string>
     */
    private function terms(mixed $terms): array
    {
        return collect((array) $terms)
            ->map(fn (mixed $term): string => trim((string) $term))
            ->filter(fn (string $term): bool => $term !== '')
            ->unique(fn (string $term): string => mb_strtolower($term))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>|null  $body
     * @param  array<string, string>  $headers
     * @return array<mixed>
     */
    private function send(string $method, string $path, Ability $ability, User $user, Workspace $workspace, ?array $body = null, array $headers = []): array
    {
        if (! Gate::forUser($user)->allows($ability->policyAbility(), $workspace)) {
            throw new AuthorizationException;
        }

        $requestId = (string) Str::uuid();
        $request = Http::baseUrl((string) config('intelligence.url'))
            ->withToken($this->signer->sign($user, $workspace, [$ability]))
            ->withHeaders(['X-Request-Id' => $requestId, ...$headers])
            ->acceptJson()
            ->connectTimeout((int) config('intelligence.connect_timeout'))
            ->timeout((int) config('intelligence.timeout'));

        try {
            $response = $request->send($method, $path, $body === null ? [] : ['json' => $body]);
        } catch (ConnectionException $exception) {
            Log::warning('Intelligence service unreachable', ['request_id' => $requestId, 'path' => $path]);

            throw IntelligenceException::unavailable($requestId, $exception);
        }

        if ($response->serverError() && data_get($response->json(), 'error.code') !== 'generation_failed') {
            Log::error('Intelligence service error', ['request_id' => $requestId, 'path' => $path, 'status' => $response->status()]);

            throw IntelligenceException::unavailable($requestId);
        }

        if ($response->failed()) {
            throw new IntelligenceException(
                (string) data_get($response->json(), 'error.code', 'internal_error'),
                (string) data_get($response->json(), 'error.message', 'The Brand Brain service refused the request.'),
                $response->status(),
                (array) data_get($response->json(), 'error.details', []),
                $requestId,
            );
        }

        return (array) data_get($response->json(), 'data', []);
    }
}
