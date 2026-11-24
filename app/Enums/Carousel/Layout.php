<?php

declare(strict_types=1);

namespace App\Enums\Carousel;

/**
 * The built-in slide designs. Each is a Blade partial, resources/views/carousels/layouts/<value>.
 * Labels are English only (Personal Brand OS, DECISIONS.md 017).
 */
enum Layout: string
{
    case Bold = 'bold';
    case Minimal = 'minimal';
    case Editorial = 'editorial';

    public const DEFAULT = self::Bold;

    public function label(): string
    {
        return match ($this) {
            self::Bold => 'Bold',
            self::Minimal => 'Minimal',
            self::Editorial => 'Editorial',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Bold => 'Big headlines, a color block and a numbered progress bar.',
            self::Minimal => 'Lots of white space, your name on every slide.',
            self::Editorial => 'Serif type and numbered sections, like a magazine page.',
        };
    }
}
