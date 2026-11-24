<?php

declare(strict_types=1);

namespace App\Enums\Carousel;

/**
 * Slide dimensions in CSS pixels, which are also the PNG pixels (device scale 1).
 * Portrait 4:5 suits LinkedIn, Instagram and Threads; square suits every network.
 */
enum Size: string
{
    case Portrait = 'portrait';
    case Square = 'square';

    public const DEFAULT = self::Portrait;

    public function label(): string
    {
        return match ($this) {
            self::Portrait => 'Portrait 4:5 (1080 × 1350)',
            self::Square => 'Square 1:1 (1080 × 1080)',
        };
    }

    public function width(): int
    {
        return 1080;
    }

    public function height(): int
    {
        return match ($this) {
            self::Portrait => 1350,
            self::Square => 1080,
        };
    }
}
