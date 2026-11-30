<?php

declare(strict_types=1);

namespace App\Enums\Carousel;

/**
 * Where an imported thread comes from (Create > Carousels, import-thread-tool). X threads are
 * read publicly; Threads has no public read, so only the workspace's own Threads channels.
 */
enum ThreadSource: string
{
    case X = 'x';
    case Threads = 'threads';

    /** Hosts a pasted link may use, `www.` and `mobile.` removed. */
    private const array X_HOSTS = ['x.com', 'twitter.com', 'fxtwitter.com', 'vxtwitter.com', 'fixupx.com', 'fixvx.com'];

    private const array THREADS_HOSTS = ['threads.net', 'threads.com'];

    public static function fromHost(string $host): ?self
    {
        $host = strtolower((string) preg_replace('/^(www\.|mobile\.)/i', '', $host));

        if (in_array($host, self::X_HOSTS, true)) {
            return self::X;
        }

        if (in_array($host, self::THREADS_HOSTS, true)) {
            return self::Threads;
        }

        return null;
    }

    public function label(): string
    {
        return match ($this) {
            self::X => 'X',
            self::Threads => 'Threads',
        };
    }
}
