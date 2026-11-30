<?php

declare(strict_types=1);

namespace App\Exceptions\Carousel;

use RuntimeException;

/**
 * A thread that could not be imported. The message is shown to the user as is (English only,
 * DECISIONS.md 017).
 */
class ThreadImportException extends RuntimeException
{
    public static function unsupportedLink(): self
    {
        return new self('Paste a link to a post on X (x.com/…/status/…) or Threads (threads.com/@…/post/…).');
    }

    public static function notFound(): self
    {
        return new self("Couldn't find that post. Check the link: private and deleted posts can't be imported.");
    }

    public static function unavailable(): self
    {
        return new self("Couldn't reach the network to read that thread. Try again in a minute, or paste the text instead.");
    }

    public static function threadsNotConnected(string $handle): self
    {
        return new self("Threads only lets you read your own posts. Connect @{$handle} as a Threads channel in this workspace, or paste the text instead.");
    }

    public static function threadsPostNotFound(): self
    {
        return new self("Couldn't find that post among your recent Threads posts. Paste the link of the thread's first post, or paste the text instead.");
    }

    public static function empty(): self
    {
        return new self('That thread has no text to turn into slides.');
    }
}
