<?php

declare(strict_types=1);

namespace App\Support\Saved;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;

/**
 * The one spelling of a saved post's link, so the same post saved twice (with `?s=20`,
 * `?utm_source=` or `www.`) is recognised. Only query keys that name the post itself survive.
 */
final class SavedUrl
{
    /** Query keys that identify the post (YouTube's video, Facebook's story). */
    private const array KEEP_QUERY = ['v', 'id', 'story_fbid'];

    public static function normalize(string $url): string
    {
        $uri = Uri::of(trim($url));
        $host = Str::of((string) $uri->host())->lower()->chopStart('www.')->toString();
        $path = rtrim($uri->path() === null ? '' : '/'.ltrim($uri->path(), '/'), '/');
        $query = Arr::only($uri->query()->all(), self::KEEP_QUERY);
        $normalized = "https://{$host}{$path}";

        if (filled($query)) {
            ksort($query);
            $queryString = Arr::query($query);

            return "{$normalized}?{$queryString}";
        }

        return $normalized;
    }

    public static function hash(string $url): string
    {
        return hash('sha256', self::normalize($url));
    }
}
