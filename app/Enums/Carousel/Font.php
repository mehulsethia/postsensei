<?php

declare(strict_types=1);

namespace App\Enums\Carousel;

/**
 * Type families drawn from the fonts the renderer's machine has. No web font is loaded,
 * so a slide renders the same with the network off.
 */
enum Font: string
{
    case Sans = 'sans';
    case Serif = 'serif';
    case Rounded = 'rounded';
    case Mono = 'mono';

    public function label(): string
    {
        return match ($this) {
            self::Sans => 'Sans (Helvetica Neue)',
            self::Serif => 'Serif (Georgia)',
            self::Rounded => 'Rounded (Avenir Next)',
            self::Mono => 'Mono (Menlo)',
        };
    }

    /** The CSS font-family stack, emoji last so they render in color. */
    public function stack(): string
    {
        return match ($this) {
            self::Sans => '"Helvetica Neue", Helvetica, Arial, sans-serif, "Apple Color Emoji", "Noto Color Emoji"',
            self::Serif => 'Georgia, "Times New Roman", serif, "Apple Color Emoji", "Noto Color Emoji"',
            self::Rounded => '"Avenir Next", Avenir, "Helvetica Neue", sans-serif, "Apple Color Emoji", "Noto Color Emoji"',
            self::Mono => 'Menlo, "SF Mono", Consolas, monospace, "Apple Color Emoji", "Noto Color Emoji"',
        };
    }
}
