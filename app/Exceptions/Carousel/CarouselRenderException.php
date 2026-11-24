<?php

declare(strict_types=1);

namespace App\Exceptions\Carousel;

use RuntimeException;

/**
 * Headless Chrome could not draw a carousel: the binary is missing, it failed or it timed out.
 * The message is written for the person who runs the app.
 */
class CarouselRenderException extends RuntimeException
{
    public static function binaryMissing(string $binary): self
    {
        return new self("Couldn't find Chrome at {$binary}. Install Google Chrome or set CAROUSEL_CHROME_BINARY, then try again.");
    }

    public static function failed(string $detail): self
    {
        return new self("Couldn't render the carousel. {$detail}");
    }
}
