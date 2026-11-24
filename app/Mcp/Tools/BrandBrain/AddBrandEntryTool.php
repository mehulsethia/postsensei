<?php

declare(strict_types=1);

namespace App\Mcp\Tools\BrandBrain;

use App\Enums\Intelligence\EntryKind;
use App\Enums\Intelligence\Sensitivity;
use App\Enums\Intelligence\TargetPlatform;
use App\Enums\Intelligence\Verification;
use App\Exceptions\Intelligence\IntelligenceException;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Mcp\Concerns\UsesBrandBrain;
use App\Models\Workspace;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
#[Description('Save something the user told you into their Brand Brain, so later drafts can use it: a story, fact, opinion, achievement, pillar, voice rule, writing sample, words to use or avoid, an exclusion or a correction. Only save what the user said or confirmed, in their words; never your own suggestion. Biography, stories, facts and achievements are saved unverified: the user confirms them in Create > Brand Brain before drafts use them. Ask the user before saving anything marked private.')]
class AddBrandEntryTool extends Tool
{
    use AuthorizesMcpTool, UsesBrandBrain;

    private const string SOURCE = 'Added from an AI conversation (MCP).';

    public function handle(Request $request, IntelligenceClient $client): Response|ResponseFactory
    {
        $workspace = $this->authorizeCurrentWorkspace($request, 'manageBrandBrain');

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        $validated = $request->validate([
            'brand_id' => ['nullable', 'uuid'],
            'kind' => ['required', Rule::enum(EntryKind::class)],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:20000'],
            'terms' => ['nullable', 'array', 'max:50'],
            'terms.*' => ['string', 'max:80'],
            'platform' => ['nullable', Rule::enum(TargetPlatform::class)],
            'source_url' => ['nullable', 'url:http,https', 'max:2000'],
            'private' => ['nullable', 'boolean'],
        ]);

        $kind = EntryKind::from((string) data_get($validated, 'kind'));

        try {
            $brandId = $this->resolveBrandId($client, $request->user(), $workspace, data_get($validated, 'brand_id'));

            if (! is_string($brandId)) {
                return $brandId;
            }

            $entry = $client->createEntry($request->user(), $workspace, $brandId, [
                'kind' => $kind->value,
                'title' => data_get($validated, 'title'),
                'body' => (string) data_get($validated, 'body', ''),
                'terms' => data_get($validated, 'terms', []),
                'platform' => data_get($validated, 'platform'),
                'source_url' => data_get($validated, 'source_url'),
                'verification' => $this->verification($kind)->value,
                'sensitivity' => $this->sensitivity((bool) data_get($validated, 'private', false))->value,
                'source_reference' => self::SOURCE,
            ]);
        } catch (IntelligenceException $exception) {
            return $this->brandBrainError($exception);
        }

        return Response::structured([
            'entry' => [
                'entry_id' => data_get($entry, 'entry_id'),
                'version' => data_get($entry, 'version'),
                'kind' => data_get($entry, 'kind'),
                'title' => data_get($entry, 'title'),
                'verification' => data_get($entry, 'verification'),
                'sensitivity' => data_get($entry, 'sensitivity'),
            ],
            'needs_confirmation' => $kind->isFactual(),
        ]);
    }

    /** A model may have misheard: facts about the person wait for the user's confirmation. */
    private function verification(EntryKind $kind): Verification
    {
        if ($kind->isFactual()) {
            return Verification::Unverified;
        }

        return Verification::Confirmed;
    }

    private function sensitivity(bool $private): Sensitivity
    {
        if ($private) {
            return Sensitivity::Private;
        }

        return Sensitivity::Normal;
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'brand_id' => $schema->string()->description('Brand id from list-brands-tool. Optional when the workspace has one active brand.'),
            'kind' => $schema->string()->enum(array_column(EntryKind::cases(), 'value'))->required()->description('What the entry is. lexicon_use and lexicon_avoid need terms.'),
            'title' => $schema->string()->required()->description('A short name for the entry.'),
            'body' => $schema->string()->description('The entry itself, in the user\'s words. For a sample, the full post text.'),
            'terms' => $schema->array()->items($schema->string())->description('Words or phrases, for lexicon_use, lexicon_avoid and exclusion.'),
            'platform' => $schema->string()->enum(array_column(TargetPlatform::cases(), 'value'))->description('For a writing sample: the network it was written for.'),
            'source_url' => $schema->string()->description('Where it comes from, when it has a public URL (a published post).'),
            'private' => $schema->boolean()->description('True keeps it out of every model prompt and every context this server returns. Only when the user asks.'),
        ];
    }
}
