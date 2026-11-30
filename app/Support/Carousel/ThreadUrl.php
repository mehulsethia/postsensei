<?php

declare(strict_types=1);

namespace App\Support\Carousel;

use App\Enums\Carousel\ThreadSource;
use Illuminate\Support\Uri;
use Throwable;

/**
 * A pasted link to one post of a thread: `x.com/<handle>/status/<id>` (twitter.com and the
 * FxEmbed mirrors too) or `threads.net/@<handle>/post/<code>` (threads.com too). Only the post
 * id is ever sent anywhere, to a host from config, never the pasted URL itself.
 */
final readonly class ThreadUrl
{
    public function __construct(
        public ThreadSource $source,
        public string $handle,
        public string $postId,
    ) {}

    public static function parse(string $url): ?self
    {
        $url = trim($url);

        if (preg_match('~^[a-z][a-z0-9+.-]*://~i', $url) !== 1) {
            $url = "https://{$url}";
        }

        try {
            $uri = Uri::of($url);
        } catch (Throwable) {
            return null;
        }

        $source = ThreadSource::fromHost((string) $uri->host());

        if ($source === null) {
            return null;
        }

        $segments = $uri->pathSegments()->values();

        if ($source === ThreadSource::X) {
            return self::x($segments->all());
        }

        return self::threads($segments->all());
    }

    /**
     * @param  list<string>  $segments
     */
    private static function x(array $segments): ?self
    {
        $handle = (string) data_get($segments, 0, '');
        $postId = (string) data_get($segments, 2, '');

        if (data_get($segments, 1) !== 'status' || preg_match('/^\d{1,25}$/', $postId) !== 1) {
            return null;
        }

        if (preg_match('/^[A-Za-z0-9_]{1,15}$/', $handle) !== 1) {
            return null;
        }

        return new self(ThreadSource::X, $handle, $postId);
    }

    /**
     * @param  list<string>  $segments
     */
    private static function threads(array $segments): ?self
    {
        $handle = ltrim((string) data_get($segments, 0, ''), '@');
        $code = (string) data_get($segments, 2, '');

        if (data_get($segments, 1) !== 'post' || preg_match('/^[A-Za-z0-9_-]{5,40}$/', $code) !== 1) {
            return null;
        }

        if (preg_match('/^[A-Za-z0-9._]{1,30}$/', $handle) !== 1) {
            return null;
        }

        return new self(ThreadSource::Threads, $handle, $code);
    }
}
