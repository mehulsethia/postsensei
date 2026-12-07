<?php

declare(strict_types=1);

namespace App\Exceptions\Remix;

use RuntimeException;

/**
 * A link Create > Remix could not read. The message is shown to the user in their language
 * (`remix.errors.*`); each one says what to do next, since pasting the text or a screenshot
 * always works.
 */
class SourcePostException extends RuntimeException
{
    public static function invalidUrl(): self
    {
        return new self(__('remix.errors.invalid_url'));
    }

    public static function notFound(): self
    {
        return new self(__('remix.errors.not_found'));
    }

    public static function unavailable(): self
    {
        return new self(__('remix.errors.unavailable'));
    }

    public static function noTextInScreenshot(): self
    {
        return new self(__('remix.errors.no_text_in_screenshot'));
    }

    public static function needsSignIn(string $network): self
    {
        return new self(__('remix.errors.needs_sign_in', ['network' => $network]));
    }
}
