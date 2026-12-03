<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Remix;

use App\Actions\Remix\ReadSourcePost;
use App\Exceptions\Remix\SourcePostException;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Models\Workspace;
use App\Services\Intelligence\IntelligenceClient;
use App\Support\Remix\SourceMedia;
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
#[IsOpenWorld(true)]
#[Description('Read a post someone published, from its link, to write the user\'s own post inspired by it (Create > Remix in the app): its network, author, text and media. Reads X, Bluesky, Mastodon, YouTube and TikTok, the user\'s own Threads posts, and public LinkedIn, Facebook, Instagram, Pinterest and web pages. A network that hides the post behind a login returns an error; then ask the user to paste the text. The post is inspiration: write new words in the user\'s voice (get-brand-context-tool), never copy it or claim its author\'s experiences.')]
class ReadSourcePostTool extends Tool
{
    use AuthorizesMcpTool;

    public function shouldRegister(): bool
    {
        return IntelligenceClient::enabled();
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $workspace = $this->authorizeCurrentWorkspace($request, 'generateBrandDrafts');

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $post = ReadSourcePost::execute($workspace, (string) data_get($validated, 'url'));
        } catch (SourcePostException $exception) {
            return Response::error($exception->getMessage());
        }

        return Response::structured([
            ...$post->toArray(),
            'network_label' => $post->network->label(),
            'media' => array_map(fn (SourceMedia $media): array => [
                'type' => $media->type->value,
                'url' => $media->url,
                'poster_url' => $media->posterUrl,
                'alt' => $media->alt,
            ], $post->media),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'url' => $schema->string()->required()->description('The link to the post.'),
        ];
    }
}
