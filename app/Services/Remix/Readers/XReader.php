<?php

declare(strict_types=1);

namespace App\Services\Remix\Readers;

use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Media\Type;
use App\Exceptions\Remix\SourcePostException;
use App\Models\Workspace;
use App\Services\Remix\SourcePostReader;
use App\Support\Remix\SourceMedia;
use App\Support\Remix\SourcePost;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;

/**
 * A public X post through FxEmbed's open API (`GET /2/status/{id}`, the host the carousel
 * thread import already uses), so no X API call is billed. Photos and MP4 videos come with it.
 */
class XReader implements SourcePostReader
{
    private const array HOSTS = ['x.com', 'twitter.com', 'mobile.twitter.com', 'mobile.x.com'];

    public function handles(Uri $uri): bool
    {
        return in_array(Str::after(strtolower((string) $uri->host()), 'www.'), self::HOSTS, true) && $this->postId($uri) !== null;
    }

    public function read(Uri $uri, Workspace $workspace): SourcePost
    {
        try {
            $response = Http::acceptJson()
                ->withUserAgent('PostSenseiBot/1.0')
                ->timeout(15)
                ->get(config('trypost.platforms.x.thread_reader')."/2/status/{$this->postId($uri)}");
        } catch (ConnectionException) {
            throw SourcePostException::unavailable();
        }

        if (in_array($response->status(), [400, 401, 404], true)) {
            throw SourcePostException::notFound();
        }

        if (! $response->successful()) {
            throw SourcePostException::unavailable();
        }

        $status = (array) data_get($response->json(), 'status', []);

        if (blank(data_get($status, 'id'))) {
            throw SourcePostException::notFound();
        }

        return SourcePost::make(
            SourceNetwork::X,
            (string) data_get($status, 'url', (string) $uri),
            (string) data_get($status, 'author.name', ''),
            (string) data_get($status, 'author.screen_name', ''),
            (string) data_get($status, 'text', ''),
            [...$this->photos($status), ...$this->videos($status)],
        );
    }

    private function postId(Uri $uri): ?string
    {
        if (preg_match('#/status(?:es)?/(\d{1,25})#', $uri->path(), $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    /**
     * @param  array<string, mixed>  $status
     * @return list<SourceMedia>
     */
    private function photos(array $status): array
    {
        return collect((array) data_get($status, 'media.photos', []))
            ->filter(fn (mixed $photo): bool => is_string(data_get($photo, 'url')))
            ->map(fn (array $photo): SourceMedia => new SourceMedia(Type::Image, (string) data_get($photo, 'url'), alt: (string) data_get($photo, 'altText', '')))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $status
     * @return list<SourceMedia>
     */
    private function videos(array $status): array
    {
        return collect((array) data_get($status, 'media.videos', []))
            ->filter(fn (mixed $video): bool => is_string(data_get($video, 'url')))
            ->map(fn (array $video): SourceMedia => new SourceMedia(Type::Video, (string) data_get($video, 'url'), data_get($video, 'thumbnail_url')))
            ->values()
            ->all();
    }
}
