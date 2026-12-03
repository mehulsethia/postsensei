<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Saved;

use App\Actions\Saved\ListSavedItems;
use App\Enums\Intelligence\SourceNetwork;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Models\SavedItem;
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
#[Description('List posts the user saved from other people (LinkedIn, X, Instagram, Threads and more) to Create > Saved, newest first: the network, author, link, text and how many images or videos each has. Use them as inspiration for the user\'s own posts: these are other people\'s words and experiences, never the user\'s own, so never copy them or present their stories as the user\'s.')]
class ListSavedItemsTool extends Tool
{
    use AuthorizesMcpTool;

    public const int DEFAULT_LIMIT = 20;

    public const int MAX_LIMIT = 50;

    public function handle(Request $request): Response|ResponseFactory
    {
        $workspace = $this->authorizeCurrentWorkspace($request, 'createPost');

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        $validated = $request->validate([
            'network' => ['nullable', 'string', Rule::enum(SourceNetwork::class)],
            'search' => ['nullable', 'string', 'max:200'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_LIMIT],
        ]);

        $items = ListSavedItems::query(
            $workspace,
            SourceNetwork::tryFrom((string) data_get($validated, 'network')),
            data_get($validated, 'search'),
        )->limit((int) data_get($validated, 'limit', self::DEFAULT_LIMIT))->get();

        return Response::structured([
            'saved_items' => $items->map(fn (SavedItem $item): array => [
                'id' => $item->id,
                'network' => $item->network->value,
                'url' => $item->source_url,
                'author_name' => $item->author_name,
                'author_handle' => $item->author_handle,
                'text' => $item->text,
                'posted_at' => $item->posted_at?->toISOString(),
                'saved_at' => $item->created_at->toISOString(),
                'image_count' => collect($item->media)->where('type', 'image')->count(),
                'has_video' => collect($item->media)->contains('type', 'video'),
            ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'network' => $schema->string()->enum(array_map(fn (SourceNetwork $network): string => $network->value, SourceNetwork::cases()))->description('Only posts from this network.'),
            'search' => $schema->string()->description('Words to look for in the text or the author.'),
            'limit' => $schema->integer()->min(1)->max(self::MAX_LIMIT)->default(self::DEFAULT_LIMIT)->description('How many posts to return.'),
        ];
    }
}
