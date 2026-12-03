<?php

declare(strict_types=1);

namespace App\Services\Remix\Readers;

use App\Enums\Carousel\ThreadSource;
use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Media\Type;
use App\Exceptions\Carousel\ThreadImportException;
use App\Exceptions\Remix\SourcePostException;
use App\Models\Workspace;
use App\Services\Carousel\ThreadsThreadReader;
use App\Services\Remix\SourcePostReader;
use App\Support\Carousel\ThreadUrl;
use App\Support\Remix\SourceMedia;
use App\Support\Remix\SourcePost;
use Illuminate\Support\Uri;

/**
 * A Threads post. Threads shows posts only to signed-in people and offers no public read, so
 * only posts of a Threads channel connected to the workspace can be read, with its own token
 * (the carousel thread import's reader). Anything else asks for the text or a screenshot.
 */
class ThreadsReader implements SourcePostReader
{
    public function __construct(private ThreadsThreadReader $reader) {}

    public function handles(Uri $uri): bool
    {
        return ThreadSource::fromHost((string) $uri->host()) === ThreadSource::Threads;
    }

    public function read(Uri $uri, Workspace $workspace): SourcePost
    {
        $url = ThreadUrl::parse((string) $uri);

        if ($url === null) {
            throw SourcePostException::invalidUrl();
        }

        try {
            $thread = $this->reader->read($workspace, $url);
        } catch (ThreadImportException) {
            throw SourcePostException::needsSignIn('Threads');
        }

        $first = $thread->posts[0] ?? null;

        if ($first === null) {
            throw SourcePostException::notFound();
        }

        return SourcePost::make(
            SourceNetwork::Threads,
            $thread->url,
            $thread->authorName,
            $thread->authorHandle,
            $first->text,
            $this->photo($first->photoUrl),
        );
    }

    /**
     * @return list<SourceMedia>
     */
    private function photo(?string $url): array
    {
        if (blank($url)) {
            return [];
        }

        return [new SourceMedia(Type::Image, $url)];
    }
}
