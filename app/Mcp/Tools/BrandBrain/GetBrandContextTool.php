<?php

declare(strict_types=1);

namespace App\Mcp\Tools\BrandBrain;

use App\Enums\Intelligence\Objective;
use App\Enums\Intelligence\Playbook;
use App\Enums\Intelligence\TargetPlatform;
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

#[IsReadOnly(true)]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
#[Description('Get the Brand Brain context to write a post in the user\'s own voice: identity and positioning, voice rules, words to use and avoid, exclusions and corrections (hard rules, never break them), the chosen pillar, knowledge entries (stories, facts, opinions, expertise) ranked for the topic and writing samples. Call it before drafting any post. Never invent experiences, numbers or results: use only what this context or the user gives you. Private entries and unconfirmed facts are never included. With platform, the response also carries that network\'s playbook and character limit. Save the result as a draft with create-post-tool.')]
class GetBrandContextTool extends Tool
{
    use AuthorizesMcpTool, UsesBrandBrain;

    public function handle(Request $request, IntelligenceClient $client): Response|ResponseFactory
    {
        $workspace = $this->authorizeCurrentWorkspace($request, 'generateBrandDrafts');

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        $validated = $request->validate([
            'brand_id' => ['nullable', 'uuid'],
            'topic' => ['nullable', 'string', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'objective' => ['nullable', Rule::enum(Objective::class)],
            'pillar_entry_id' => ['nullable', 'uuid'],
            'platform' => ['nullable', Rule::enum(Playbook::class)],
        ]);

        $playbook = Playbook::tryFrom((string) data_get($validated, 'platform', ''));

        try {
            $brandId = $this->resolveBrandId($client, $request->user(), $workspace, data_get($validated, 'brand_id'));

            if (! is_string($brandId)) {
                return $brandId;
            }

            $context = $client->brandContext($request->user(), $workspace, $brandId, [
                'topic' => (string) data_get($validated, 'topic', ''),
                'instructions' => (string) data_get($validated, 'instructions', ''),
                'objective' => data_get($validated, 'objective'),
                'pillar_entry_id' => data_get($validated, 'pillar_entry_id'),
                'platform' => ($playbook?->targetPlatform() ?? TargetPlatform::Generic)->value,
            ]);
        } catch (IntelligenceException $exception) {
            return $this->brandBrainError($exception);
        }

        return Response::structured([
            'context' => $context,
            'playbook' => $this->playbook($playbook),
        ]);
    }

    /**
     * @return array{platform: string, max_length: int, guide: string}|null
     */
    private function playbook(?Playbook $playbook): ?array
    {
        if ($playbook === null) {
            return null;
        }

        return [
            'platform' => $playbook->value,
            'max_length' => $playbook->platform()->maxContentLength(),
            'guide' => $playbook->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'brand_id' => $schema->string()->description('Brand id from list-brands-tool. Optional when the workspace has one active brand.'),
            'topic' => $schema->string()->description('What the post is about, in a sentence. Ranks the stories, facts and opinions that match it.'),
            'instructions' => $schema->string()->description('Extra direction from the user (angle, audience, length).'),
            'objective' => $schema->string()->enum(array_column(Objective::cases(), 'value'))->description('The goal of the post.'),
            'pillar_entry_id' => $schema->string()->description('A pillar entry_id from context.pillars, to anchor the post in that pillar.'),
            'platform' => $schema->string()->enum(array_column(Playbook::cases(), 'value'))->description('The network the post is for. Adds its playbook and limit.'),
        ];
    }
}
