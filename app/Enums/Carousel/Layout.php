<?php

declare(strict_types=1);

namespace App\Enums\Carousel;

/**
 * The built-in slide designs. Each is a Blade partial, resources/views/carousels/layouts/<value>.
 * Labels are English only (PostSensei, DECISIONS.md 017).
 */
enum Layout: string
{
    case Bold = 'bold';
    case Minimal = 'minimal';
    case Editorial = 'editorial';
    case Tweet = 'tweet';

    public const DEFAULT = self::Bold;

    public function label(): string
    {
        return match ($this) {
            self::Bold => 'Bold',
            self::Minimal => 'Minimal',
            self::Editorial => 'Editorial',
            self::Tweet => 'Tweet',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Bold => 'Big headlines, a color block and a numbered progress bar.',
            self::Minimal => 'Lots of white space, your name on every slide.',
            self::Editorial => 'Serif type and numbered sections, like a magazine page.',
            self::Tweet => 'Each slide looks like a post on X: profile photo, name, handle and the text.',
        };
    }
}
