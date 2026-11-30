<?php

declare(strict_types=1);

namespace App\Actions\Carousel;

use App\Enums\Carousel\ThreadSource;
use App\Exceptions\Carousel\ThreadImportException;
use App\Models\Workspace;
use App\Services\Carousel\CarouselPhotos;
use App\Services\Carousel\ThreadsThreadReader;
use App\Services\Carousel\XThreadReader;
use App\Support\Carousel\ImportedThread;
use App\Support\Carousel\ThreadSlides;
use App\Support\Carousel\ThreadUrl;

/**
 * Reads the thread a pasted X or Threads link points at, for Create > Carousels and
 * import-thread-tool. Only the posts' photos and the author's profile photo are kept, as temporary uploads. Throws ThreadImportException with a message for the user.
 */
class ImportThread
{
    public static function execute(Workspace $workspace, string $url): ImportedThread
    {
        $link = ThreadUrl::parse($url);

        if ($link === null) {
            throw ThreadImportException::unsupportedLink();
        }

        $thread = match ($link->source) {
            ThreadSource::X => app(XThreadReader::class)->read($link),
            ThreadSource::Threads => app(ThreadsThreadReader::class)->read($workspace, $link),
        };

        if (blank($thread->posts)) {
            throw ThreadImportException::empty();
        }

        return self::copyAvatar($workspace, self::copyPhotos($workspace, $thread));
    }

    /** Copies the author's profile photo, so the slides show it. One that fails leaves initials. */
    private static function copyAvatar(Workspace $workspace, ImportedThread $thread): ImportedThread
    {
        $photos = app(CarouselPhotos::class);

        if (filled($thread->avatarPath)) {
            return $thread->withAvatarId($photos->copyFromStorage($workspace, (string) $thread->avatarPath, 'thread-author')?->id);
        }

        if (filled($thread->avatarUrl)) {
            return $thread->withAvatarId($photos->copyFromNetwork($workspace, (string) $thread->avatarUrl, $thread->source, 'thread-author')?->id);
        }

        return $thread;
    }

    /**
     * Copies the photos of the posts that fit on slides into workspace uploads, so the slides
     * can draw them. A photo that cannot be copied is left out.
     */
    private static function copyPhotos(Workspace $workspace, ImportedThread $thread): ImportedThread
    {
        $photos = app(CarouselPhotos::class);
        $posts = [];

        foreach ($thread->posts as $index => $post) {
            if ($index >= ThreadSlides::POST_SLIDES || blank($post->photoUrl)) {
                $posts[] = $post;

                continue;
            }

            $number = $index + 1;
            $media = $photos->copyFromNetwork($workspace, (string) $post->photoUrl, $thread->source, "thread-photo-{$number}");
            $posts[] = $post->withImageId($media?->id);
        }

        return $thread->withPosts($posts);
    }
}
