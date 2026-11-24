<?php

declare(strict_types=1);

namespace App\Mcp\Tools\BrandBrain;

use App\Exceptions\Intelligence\IntelligenceException;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Mcp\Concerns\UsesBrandBrain;
use App\Models\Workspace;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Contracts\JsonSchema\JsonSchema;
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
#[Description('List the Brand Brains of the current workspace: each brand is a person or business whose identity, voice, stories, pillars and writing samples drafts are grounded in. Pass a brand id to get-brand-context-tool and add-brand-entry-tool; with a single active brand they pick it on their own.')]
class ListBrandsTool extends Tool
{
    use AuthorizesMcpTool, UsesBrandBrain;

    public function handle(Request $request, IntelligenceClient $client): Response|ResponseFactory
    {
        $workspace = $this->authorizeCurrentWorkspace($request, 'viewBrandBrain');

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        try {
            $brands = $client->brands($request->user(), $workspace);
        } catch (IntelligenceException $exception) {
            return $this->brandBrainError($exception);
        }

        return Response::structured([
            'brands' => collect($brands)->map(fn (array $brand): array => [
                'id' => data_get($brand, 'id'),
                'name' => data_get($brand, 'name'),
                'description' => data_get($brand, 'description'),
                'status' => data_get($brand, 'status'),
                'active_entries' => data_get($brand, 'entry_count'),
            ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
