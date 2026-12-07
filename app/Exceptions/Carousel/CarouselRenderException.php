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
        return new self(__('carousels.errors.chrome_missing', ['binary' => $binary]));
    }

    public static function failed(string $detail): self
    {
        return new self(trim(__('carousels.errors.render_failed').' '.$detail));
    }
}
