<?php

declare(strict_types=1);

namespace App\Support\Saved;

use App\Enums\Intelligence\SourceNetwork;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;

/**
 * The network's own embed of a saved post ("View original"), so its video, images and text load
 * from the network as they are, without copying anything (DECISIONS.md 027). Only the post's id is
 * read from the saved link, by a strict pattern, and the embed host comes from the config, so a
 * saved link can never choose what the page frames. Null for anything that is not a post of a
 * network with an embed.
 */
final class SavedEmbed
{
    private const string X_STATUS = '#^/[A-Za-z0-9_]{1,15}/status/(\d{1,25})$#';

    private const string LINKEDIN_URN = '#urn:li:(activity|share|ugcPost):(\d{10,25})#';

    private const string LINKEDIN_POST_SLUG = '#^/posts/[^/]*-activity-(\d{10,25})-#';

    private const string INSTAGRAM_POST = '#^(?:/[A-Za-z0-9._]{1,30})?/(?:p|reel|reels|tv)/([A-Za-z0-9_-]{5,40})$#';

    private const string THREADS_POST = '#^/@([A-Za-z0-9._]{1,30})/post/([A-Za-z0-9_-]{5,40})$#';

    private const string YOUTUBE_ID = '#^[A-Za-z0-9_-]{11}$#';

    private const string YOUTUBE_SHORT = '#^/shorts/([^/]+)$#';

    public static function url(SourceNetwork $network, string $link): ?string
    {
        $uri = Uri::of(trim($link));
        $host = Str::of((string) $uri->host())->lower()->chopStart('www.')->toString();
        $path = rtrim('/'.ltrim((string) $uri->path(), '/'), '/');

        if (blank($host)) {
            return null;
        }

        return match ($network) {
            SourceNetwork::X => self::x($host, $path),
            SourceNetwork::LinkedIn => self::linkedIn($host, $path),
            SourceNetwork::Instagram => self::instagram($host, $path),
            SourceNetwork::Threads => self::threads($host, $path),
            SourceNetwork::YouTube => self::youTube($host, $path, $uri),
            SourceNetwork::Facebook,
            SourceNetwork::TikTok,
            SourceNetwork::Bluesky,
            SourceNetwork::Mastodon,
            SourceNetwork::Pinterest,
            SourceNetwork::Web,
            SourceNetwork::Manual => null,
        };
    }

    private static function x(string $host, string $path): ?string
    {
        if (! in_array($host, ['x.com', 'twitter.com', 'mobile.twitter.com'], true)) {
            return null;
        }

        if (! preg_match(self::X_STATUS, $path, $match)) {
            return null;
        }

        $host = config('trypost.saved.embeds.x');

        return "{$host}/embed/Tweet.html?id={$match[1]}&dnt=true";
    }

    private static function linkedIn(string $host, string $path): ?string
    {
        if ($host !== 'linkedin.com') {
            return null;
        }

        $embedHost = config('trypost.saved.embeds.linkedin');

        if (preg_match(self::LINKEDIN_URN, $path, $match)) {
            return "{$embedHost}/embed/feed/update/urn:li:{$match[1]}:{$match[2]}";
        }

        if (preg_match(self::LINKEDIN_POST_SLUG, $path, $match)) {
            return "{$embedHost}/embed/feed/update/urn:li:activity:{$match[1]}";
        }

        return null;
    }

    private static function instagram(string $host, string $path): ?string
    {
        if ($host !== 'instagram.com') {
            return null;
        }

        if (! preg_match(self::INSTAGRAM_POST, $path, $match)) {
            return null;
        }

        $embedHost = config('trypost.saved.embeds.instagram');

        return "{$embedHost}/p/{$match[1]}/embed/captioned/";
    }

    private static function threads(string $host, string $path): ?string
    {
        if (! in_array($host, ['threads.com', 'threads.net'], true)) {
            return null;
        }

        if (! preg_match(self::THREADS_POST, $path, $match)) {
            return null;
        }

        $embedHost = config('trypost.saved.embeds.threads');

        return "{$embedHost}/@{$match[1]}/post/{$match[2]}/embed";
    }

    private static function youTube(string $host, string $path, Uri $uri): ?string
    {
        $id = self::youTubeId($host, $path, $uri);

        if (! preg_match(self::YOUTUBE_ID, $id)) {
            return null;
        }

        $embedHost = config('trypost.saved.embeds.youtube');

        return "{$embedHost}/embed/{$id}";
    }

    private static function youTubeId(string $host, string $path, Uri $uri): string
    {
        if ($host === 'youtu.be') {
            return ltrim($path, '/');
        }

        if (! in_array($host, ['youtube.com', 'm.youtube.com'], true)) {
            return '';
        }

        if (preg_match(self::YOUTUBE_SHORT, $path, $match)) {
            return $match[1];
        }

        if ($path === '/watch') {
            return (string) $uri->query()->get('v', '');
        }

        return '';
    }
}
