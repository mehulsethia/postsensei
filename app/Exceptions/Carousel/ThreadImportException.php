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
        return new self(__('carousels.errors.unsupported_link'));
    }

    public static function notFound(): self
    {
        return new self(__('carousels.errors.not_found'));
    }

    public static function unavailable(): self
    {
        return new self(__('carousels.errors.unavailable'));
    }

    public static function threadsNotConnected(string $handle): self
    {
        return new self(__('carousels.errors.threads_not_connected', ['handle' => $handle]));
    }

    public static function threadsPostNotFound(): self
    {
        return new self(__('carousels.errors.threads_post_not_found'));
    }

    public static function empty(): self
    {
        return new self(__('carousels.errors.empty'));
    }
}
