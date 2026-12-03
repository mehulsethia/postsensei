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
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Uri;

/**
 * A public Bluesky post through the public AppView (`app.bsky.feed.getPosts`), no account
 * needed. Images come as files; a video only streams (HLS), so its poster frame stands in.
 */
class BlueskyReader implements SourcePostReader
{
    public function handles(Uri $uri): bool
    {
        return strtolower((string) $uri->host()) === strtolower((string) Uri::of(config('trypost.platforms.bluesky.web_app'))->host())
            && $this->parts($uri) !== null;
    }

    public function read(Uri $uri, Workspace $workspace): SourcePost
    {
        [$actor, $postKey] = $this->parts($uri);
        $did = str_starts_with($actor, 'did:') ? $actor : (string) data_get($this->get('com.atproto.identity.resolveHandle', ['handle' => $actor])->json(), 'did', '');

        if (blank($did)) {
            throw SourcePostException::notFound();
        }

        $post = data_get($this->get('app.bsky.feed.getPosts', ['uris' => "at://{$did}/app.bsky.feed.post/{$postKey}"])->json(), 'posts.0');

        if (! is_array($post)) {
            throw SourcePostException::notFound();
        }

        return SourcePost::make(
            SourceNetwork::Bluesky,
            (string) $uri,
            (string) data_get($post, 'author.displayName', ''),
            (string) data_get($post, 'author.handle', $actor),
            (string) data_get($post, 'record.text', ''),
            $this->media((array) data_get($post, 'embed', [])),
        );
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function parts(Uri $uri): ?array
    {
        if (preg_match('#^/profile/([^/]+)/post/([A-Za-z0-9]{1,30})$#', '/'.ltrim((string) $uri->path(), '/'), $matches) !== 1) {
            return null;
        }

        return [$matches[1], $matches[2]];
    }

    /**
     * Images, a video's poster, or the media of a record-with-media embed.
     *
     * @param  array<string, mixed>  $embed
     * @return list<SourceMedia>
     */
    private function media(array $embed): array
    {
        $images = collect((array) data_get($embed, 'images', data_get($embed, 'media.images', [])))
            ->filter(fn (mixed $image): bool => is_string(data_get($image, 'fullsize')))
            ->map(fn (array $image): SourceMedia => new SourceMedia(Type::Image, (string) data_get($image, 'fullsize'), alt: (string) data_get($image, 'alt', '')));
        $poster = data_get($embed, 'thumbnail', data_get($embed, 'media.thumbnail'));

        if (! is_string($poster)) {
            return $images->values()->all();
        }

        return [...$images->values()->all(), new SourceMedia(Type::Video, null, $poster, (string) data_get($embed, 'alt', ''))];
    }

    /**
     * @param  array<string, string>  $query
     */
    private function get(string $method, array $query): Response
    {
        try {
            $response = Http::acceptJson()->timeout(15)->get(config('trypost.platforms.bluesky.public_appview')."/xrpc/{$method}", $query);
        } catch (ConnectionException) {
            throw SourcePostException::unavailable();
        }

        if ($response->clientError()) {
            throw SourcePostException::notFound();
        }

        if (! $response->successful()) {
            throw SourcePostException::unavailable();
        }

        return $response;
    }
}
