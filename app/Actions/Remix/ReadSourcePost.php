<?php

declare(strict_types=1);

namespace App\Actions\Remix;

use App\Exceptions\Remix\SourcePostException;
use App\Models\Workspace;
use App\Services\Remix\Readers\BlueskyReader;
use App\Services\Remix\Readers\MastodonReader;
use App\Services\Remix\Readers\OEmbedReader;
use App\Services\Remix\Readers\OpenGraphReader;
use App\Services\Remix\Readers\ThreadsReader;
use App\Services\Remix\Readers\XReader;
use App\Services\Remix\SourcePostReader;
use App\Support\Remix\SourcePost;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use Throwable;

/**
 * Reads the post a link points to, for Create > Remix: the first reader that handles the link
 * wins, and the page's share tags are the fallback for any other site.
 */
class ReadSourcePost
{
    /** @var list<class-string<SourcePostReader>> */
    private const array READERS = [XReader::class, BlueskyReader::class, ThreadsReader::class, OEmbedReader::class, MastodonReader::class, OpenGraphReader::class];

    /**
     * @throws SourcePostException
     */
    public static function execute(Workspace $workspace, string $url): SourcePost
    {
        $uri = self::uri($url);

        foreach (self::READERS as $class) {
            $reader = app($class);

            if (! $reader->handles($uri)) {
                continue;
            }

            if ($reader instanceof MastodonReader) {
                return self::mastodonOrPage($reader, $uri, $workspace);
            }

            return $reader->read($uri, $workspace);
        }

        throw SourcePostException::invalidUrl();
    }

    /** `/@user/123` is Mastodon's shape, but other sites use it too: fall back to the page. */
    private static function mastodonOrPage(MastodonReader $reader, Uri $uri, Workspace $workspace): SourcePost
    {
        try {
            return $reader->read($uri, $workspace);
        } catch (SourcePostException) {
            return app(OpenGraphReader::class)->read($uri, $workspace);
        }
    }

    private static function uri(string $url): Uri
    {
        $url = trim($url);

        if (! Str::startsWith(Str::lower($url), ['https://', 'http://'])) {
            $url = "https://{$url}";
        }

        try {
            $uri = Uri::of($url);
        } catch (Throwable) {
            throw SourcePostException::invalidUrl();
        }

        if (blank($uri->host()) || ! Str::contains((string) $uri->host(), '.')) {
            throw SourcePostException::invalidUrl();
        }

        return $uri;
    }
}
