<?php

declare(strict_types=1);

namespace App\Mcp\Tools\BrandBrain;

use App\Enums\Intelligence\Playbook;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Models\Workspace;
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
#[Description('Get the writing playbook of a network (LinkedIn, Threads or X): how a native post is shaped there, its formatting rules and its character limit. Use it when writing for a network or repurposing a post from one network to another, together with get-brand-context-tool for the user\'s voice.')]
class GetPlatformPlaybookTool extends Tool
{
    use AuthorizesMcpTool;

    public function handle(Request $request): Response|ResponseFactory
    {
        $workspace = $this->authorizeCurrentWorkspace($request, 'createPost');

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        $validated = $request->validate([
            'platform' => ['required', Rule::enum(Playbook::class)],
        ]);

        $playbook = Playbook::from((string) data_get($validated, 'platform'));

        return Response::structured([
            'platform' => $playbook->value,
            'label' => $playbook->label(),
            'max_length' => $playbook->platform()->maxContentLength(),
            'guide' => $playbook->render(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'platform' => $schema->string()->enum(array_column(Playbook::cases(), 'value'))->required()->description('The network to write for.'),
        ];
    }
}
