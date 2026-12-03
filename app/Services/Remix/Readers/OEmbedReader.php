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
 * A public YouTube or TikTok video through the network's open oEmbed endpoint: its title (on
 * TikTok, the caption), author and cover. The video file itself is never downloaded from
 * either: neither offers it without signing in, and the cover stands in for it.
 */
class OEmbedReader implements SourcePostReader
{
    /** @var array<string, array{network: SourceNetwork, hosts: list<string>}> */
    private const array NETWORKS = [
        'youtube' => ['network' => SourceNetwork::YouTube, 'hosts' => ['youtube.com', 'm.youtube.com', 'youtu.be']],
        'tiktok' => ['network' => SourceNetwork::TikTok, 'hosts' => ['tiktok.com', 'm.tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com']],
    ];

    public function handles(Uri $uri): bool
    {
        return $this->platform($uri) !== null;
    }

    public function read(Uri $uri, Workspace $workspace): SourcePost
    {
        $platform = (string) $this->platform($uri);

        try {
            $response = Http::acceptJson()
                ->timeout(10)
                ->get(config("trypost.platforms.{$platform}.oembed").'/oembed', ['url' => (string) $uri, 'format' => 'json']);
        } catch (ConnectionException) {
            throw SourcePostException::unavailable();
        }

        if ($response->clientError()) {
            throw SourcePostException::notFound();
        }

        if (! $response->successful()) {
            throw SourcePostException::unavailable();
        }

        return SourcePost::make(
            self::NETWORKS[$platform]['network'],
            (string) $uri,
            (string) data_get($response->json(), 'author_name', ''),
            (string) data_get($response->json(), 'author_unique_id', ''),
            (string) data_get($response->json(), 'title', ''),
            $this->cover(data_get($response->json(), 'thumbnail_url')),
        );
    }

    /**
     * The video's cover, standing in for a video that is never downloaded.
     *
     * @return list<SourceMedia>
     */
    private function cover(mixed $url): array
    {
        if (! is_string($url)) {
            return [];
        }

        return [new SourceMedia(Type::Video, null, $url)];
    }

    private function platform(Uri $uri): ?string
    {
        $host = Str::after(strtolower((string) $uri->host()), 'www.');

        foreach (self::NETWORKS as $platform => $network) {
            if (in_array($host, $network['hosts'], true)) {
                return $platform;
            }
        }

        return null;
    }
}
