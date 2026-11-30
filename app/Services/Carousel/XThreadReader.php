<?php

declare(strict_types=1);

namespace App\Services\Carousel;

use App\Enums\Carousel\ThreadSource;
use App\Exceptions\Carousel\ThreadImportException;
use App\Support\Carousel\ImportedThread;
use App\Support\Carousel\ThreadPost;
use App\Support\Carousel\ThreadUrl;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Reads a public X thread from any of its posts through FxEmbed's open API
 * (`GET /2/thread/{id}`, `trypost.platforms.x.thread_reader`): the author's posts in order,
 * without an X API call, which X bills per post read. Replies by other people are not part of
 * it. The response is untrusted: only plain strings are kept, and a photo URL is fetched only
 * from the hosts ImportThread allows.
 */
class XThreadReader
{
    private const string USER_AGENT = 'PostSenseiBot/1.0';

    private const int TIMEOUT_SECONDS = 15;

    public function read(ThreadUrl $url): ImportedThread
    {
        $response = $this->get($url->postId);

        if ($response->status() === 404 || $response->status() === 400) {
            throw ThreadImportException::notFound();
        }

        if (! $response->successful()) {
            throw ThreadImportException::unavailable();
        }

        $status = (array) data_get($response->json(), 'status', []);
        $authorId = (string) data_get($status, 'author.id', '');

        if (blank($authorId)) {
            throw ThreadImportException::notFound();
        }

        $thread = data_get($response->json(), 'thread');

        if (! is_array($thread) || blank($thread)) {
            $thread = [$status];
        }

        $posts = collect($thread)
            ->filter(fn (mixed $post): bool => is_array($post) && (string) data_get($post, 'author.id', '') === $authorId)
            ->map(fn (array $post): ThreadPost => new ThreadPost(trim((string) data_get($post, 'text', '')), $this->photoUrl($post)))
            ->filter(fn (ThreadPost $post): bool => filled($post->text) || filled($post->photoUrl))
            ->values()
            ->all();

        $handle = (string) data_get($status, 'author.screen_name', $url->handle);

        return new ImportedThread(
            source: ThreadSource::X,
            authorName: (string) data_get($status, 'author.name', $handle),
            authorHandle: $handle,
            url: config('trypost.platforms.x.web_app')."/{$handle}/status/{$url->postId}",
            posts: $posts,
            avatarUrl: $this->avatarUrl($status),
            verified: data_get($status, 'author.verification.verified') === true,
        );
    }

    /**
     * The author's profile photo at 400 × 400 (X serves 200 × 200 by default, too soft for a
     * slide), else null.
     *
     * @param  array<string, mixed>  $status
     */
    private function avatarUrl(array $status): ?string
    {
        $url = data_get($status, 'author.avatar_url');

        if (! is_string($url) || blank($url)) {
            return null;
        }

        return str_replace('_200x200.', '_400x400.', $url);
    }

    /**
     * The post's first photo. Videos and GIFs are left out: a still slide would hide them.
     *
     * @param  array<string, mixed>  $post
     */
    private function photoUrl(array $post): ?string
    {
        $url = data_get($post, 'media.photos.0.url');

        if (! is_string($url) || blank($url)) {
            return null;
        }

        return $url;
    }

    private function get(string $postId): Response
    {
        try {
            return Http::acceptJson()
                ->withUserAgent(self::USER_AGENT)
                ->timeout(self::TIMEOUT_SECONDS)
                ->get(config('trypost.platforms.x.thread_reader')."/2/thread/{$postId}");
        } catch (ConnectionException) {
            throw ThreadImportException::unavailable();
        }
    }
}
