<?php

declare(strict_types=1);

namespace App\Exceptions\Remix;

use RuntimeException;

/**
 * A link Create > Remix could not read. The message is shown to the user as written; each one
 * says what to do next, since pasting the text or a screenshot always works.
 */
class SourcePostException extends RuntimeException
{
    public static function invalidUrl(): self
    {
        return new self('That doesn\'t look like a link to a post. Paste the full link, starting with https://.');
    }

    public static function notFound(): self
    {
        return new self('Couldn\'t find that post. It may be deleted or private. Check the link, or paste the text instead.');
    }

    public static function unavailable(): self
    {
        return new self('Couldn\'t reach the network just now. Try again, or paste the text instead.');
    }

    public static function needsSignIn(string $network): self
    {
        return new self("{$network} only shows this post to signed-in people, so it can't be read from a link. Paste its text or add a screenshot instead.");
    }
}
