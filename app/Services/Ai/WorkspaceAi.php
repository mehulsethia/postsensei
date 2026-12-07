<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Actions\Ai\RecordAiKeyStatus;
use App\Enums\Ai\AiKeyProblem;
use App\Enums\Ai\AiKeyStatus;
use App\Exceptions\Ai\AiKeyException;
use App\Models\Workspace;
use App\Models\WorkspaceAiKey;
use Closure;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs an in-app AI call on the workspace's own key (Settings > AI). The key is registered
 * with laravel/ai as a provider instance of its own for this call, named after the key and a
 * hash of its secret and model, so a replaced key never reuses a cached client in a worker.
 *
 * Without a key the call is refused (`ai.workspace_keys.required`, PostSensei Cloud) or runs on
 * the app's own providers (a self-hosted install). A failure the provider explains becomes an
 * `AiKeyException` the user can act on, and a refused or spent key is recorded on the key.
 */
final class WorkspaceAi
{
    /**
     * @template TResult
     *
     * @param  Closure(string|null, string|null): TResult  $call  given the provider instance
     *                                                            and model to use, or nulls for the
     *                                                            agent's own app providers
     * @return TResult
     */
    public static function run(Workspace $workspace, Closure $call): mixed
    {
        $key = self::activeKey($workspace);

        if ($key === null) {
            return $call(null, null);
        }

        try {
            $result = $call(self::register($key), $key->model);
        } catch (AiKeyException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw self::failed($key, $exception);
        }

        RecordAiKeyStatus::worked($key);

        return $result;
    }

    /**
     * The key in-app AI runs on, or null when the app's own providers serve this workspace.
     *
     * @throws AiKeyException when there is no usable key and one is required
     */
    public static function activeKey(Workspace $workspace): ?WorkspaceAiKey
    {
        $key = $workspace->activeAiKey()->first();

        if ($key === null) {
            if (self::keysRequired()) {
                throw AiKeyException::missing();
            }

            return null;
        }

        if ($key->status->blocksCalls()) {
            throw new AiKeyException(AiKeyProblem::Rejected, $key->provider);
        }

        return $key;
    }

    public static function keysRequired(): bool
    {
        return (bool) config('ai.workspace_keys.required');
    }

    /** Registers the key as a laravel/ai provider instance and returns its name. */
    public static function register(WorkspaceAiKey $key): string
    {
        $name = "workspace-key-{$key->id}-".mb_substr(hash('xxh128', "{$key->getRawOriginal('api_key')}|{$key->model}"), 0, 12);

        config(["ai.providers.{$name}" => [
            'driver' => $key->provider->driver(),
            'key' => $key->api_key,
            'url' => $key->provider->apiUrl(),
            'models' => ['text' => ['default' => $key->model]],
        ]]);

        return $name;
    }

    /**
     * Records what a failed call says about the key and returns what the user is told.
     */
    public static function failed(WorkspaceAiKey $key, Throwable $exception): Throwable
    {
        $problem = AiProviderFailure::problemFor($exception);

        if ($problem === null) {
            Log::warning('AI call failed on a workspace key', [
                'workspace_id' => $key->workspace_id,
                'provider' => $key->provider->value,
                'exception' => $exception::class,
            ]);

            return new AiKeyException(AiKeyProblem::Unavailable, $key->provider, $exception);
        }

        self::recordProblem($key, $problem, $exception->getMessage());

        return new AiKeyException($problem, $key->provider, $exception);
    }

    /** Writes the problems that are about the key itself; a rate limit or outage is not. */
    public static function recordProblem(WorkspaceAiKey $key, AiKeyProblem $problem, ?string $detail = null): void
    {
        $status = match ($problem) {
            AiKeyProblem::Rejected => AiKeyStatus::Rejected,
            AiKeyProblem::OutOfCredits => AiKeyStatus::OutOfCredits,
            AiKeyProblem::Missing, AiKeyProblem::RateLimited, AiKeyProblem::ModelUnavailable, AiKeyProblem::Unavailable => null,
        };

        if ($status !== null) {
            RecordAiKeyStatus::execute($key, $status, $detail);
        }
    }

    /**
     * The key's credential as the Intelligence service takes it, for calls it makes on the
     * workspace's behalf (Brand Brain drafts, Remix angles).
     *
     * @return array{provider: string, base_url: string, api_key: string, model: string}
     */
    public static function credentialFor(WorkspaceAiKey $key): array
    {
        return [
            'provider' => $key->provider->value,
            'base_url' => $key->provider->compatibleUrl(),
            'api_key' => $key->api_key,
            'model' => $key->model,
        ];
    }
}
