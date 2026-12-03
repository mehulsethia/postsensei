<?php

declare(strict_types=1);

namespace App\Services\Remix\Readers;

use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Media\Type;
use App\Exceptions\Remix\SourcePostException;
use App\Models\Workspace;
use App\Services\Http\SafeHttpFetcher;
use App\Services\Remix\SourcePostReader;
use App\Support\Remix\SourceMedia;
use App\Support\Remix\SourcePost;
use Illuminate\Support\Uri;
use Throwable;

/**
 * A public post on any Mastodon server (`/@user/{id}`), through that server's public statuses
 * API. The server is whatever the link names, so the request goes through the SSRF-guarded
 * fetcher. Images and MP4 videos come with it.
 */
class MastodonReader implements SourcePostReader
{
    public function __construct(private SafeHttpFetcher $fetcher) {}

    public function handles(Uri $uri): bool
    {
        return $uri->scheme() === 'https' && $this->statusId($uri) !== null;
    }

    public function read(Uri $uri, Workspace $workspace): SourcePost
    {
        $api = (string) Uri::of("https://{$uri->host()}")->withPath("api/v1/statuses/{$this->statusId($uri)}");

        try {
            $response = $this->fetcher->get($api);
        } catch (Throwable) {
            throw SourcePostException::unavailable();
        }

        if ($response->clientError()) {
            throw SourcePostException::notFound();
        }

        $status = $response->json();

        if (! $response->successful() || ! is_array($status) || ! array_key_exists('content', $status)) {
            throw SourcePostException::unavailable();
        }

        return SourcePost::make(
            SourceNetwork::Mastodon,
            (string) data_get($status, 'url', (string) $uri),
            (string) data_get($status, 'account.display_name', ''),
            (string) data_get($status, 'account.acct', ''),
            $this->plainText((string) data_get($status, 'content', '')),
            $this->media((array) data_get($status, 'media_attachments', [])),
        );
    }

    private function statusId(Uri $uri): ?string
    {
        if (preg_match('#^/@[^/]+/(\d{1,25})$#', '/'.ltrim((string) $uri->path(), '/'), $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    /** Mastodon's HTML as plain text: paragraphs and line breaks kept, tags dropped. */
    private function plainText(string $html): string
    {
        $withBreaks = preg_replace(['#<br\s*/?>#i', '#</p>\s*<p>#i'], ["\n", "\n\n"], $html) ?? $html;

        return strip_tags($withBreaks);
    }

    /**
     * @param  array<int, mixed>  $attachments
     * @return list<SourceMedia>
     */
    private function media(array $attachments): array
    {
        return collect($attachments)
            ->filter(fn (mixed $attachment): bool => in_array(data_get($attachment, 'type'), ['image', 'video', 'gifv'], true) && is_string(data_get($attachment, 'url')))
            ->map(fn (array $attachment): SourceMedia => new SourceMedia(
                data_get($attachment, 'type') === 'image' ? Type::Image : Type::Video,
                (string) data_get($attachment, 'url'),
                data_get($attachment, 'preview_url'),
                (string) data_get($attachment, 'description', ''),
            ))
            ->values()
            ->all();
    }
}
