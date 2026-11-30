<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Carousel;

use App\Actions\Carousel\ImportThread;
use App\Exceptions\Carousel\ThreadImportException;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Models\CarouselTemplate;
use App\Models\Workspace;
use App\Support\Carousel\ThreadSlides;
use Illuminate\Contracts\JsonSchema\JsonSchema;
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
#[IsOpenWorld(true)]
#[Description('Read an X or Threads thread from a link to any of its posts, to turn it into a carousel. Returns the author, the author\'s posts in order and suggested slides (one per post plus a closing slide crediting the author, with each post\'s first photo as the slide\'s image_id), ready for create-carousel-tool. Any public X thread works; on Threads only posts of a Threads channel connected to this workspace. When the thread is not the user\'s, pass author_name, author_handle, author_avatar_id and author_verified to create-carousel-tool so the slides credit the person who wrote it. Only the photos are kept, as temporary uploads.')]
class ImportThreadTool extends Tool
{
    use AuthorizesMcpTool;

    public function handle(Request $request): Response|ResponseFactory
    {
        $workspace = $this->currentWorkspace($request);

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        if ($denied = $this->denyUnlessCan($request, 'viewAny', CarouselTemplate::class)) {
            return $denied;
        }

        $validated = $request->validate([
            'url' => ['required', 'string', 'max:500'],
        ]);

        try {
            $thread = ImportThread::execute($workspace, (string) data_get($validated, 'url'));
        } catch (ThreadImportException $exception) {
            return Response::error($exception->getMessage());
        }

        $slides = ThreadSlides::from($thread);

        return Response::structured([
            'source' => $thread->source->value,
            'author_name' => $thread->authorName,
            'author_handle' => $thread->authorHandle,
            'author_avatar_id' => $thread->avatarId,
            'author_verified' => $thread->verified,
            'url' => $thread->url,
            'posts' => $thread->texts(),
            'slides' => $slides->toArray(),
            'notice' => $slides->notice(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'url' => $schema->string()->required()->description('A link to any post of the thread: x.com/<handle>/status/<id> or threads.com/@<handle>/post/<code>.'),
        ];
    }
}
