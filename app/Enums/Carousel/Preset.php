<?php

declare(strict_types=1);

namespace App\Enums\Carousel;

use App\Support\Carousel\CarouselDesign;
use App\Support\Carousel\CarouselTheme;

/**
 * Built-in designs offered next to the workspace's templates, signed with the user's name:
 * plain black and white with the Minimal layout, and the same two as posts on X (Tweet layout).
 */
enum Preset: string
{
    case Dark = 'dark';
    case Light = 'light';
    case TweetDark = 'tweet_dark';
    case TweetLight = 'tweet_light';

    /** The X blue, for the initials disc when the author has no photo. */
    private const string X_BLUE = '#1D9BF0';

    public function label(): string
    {
        return match ($this) {
            self::Dark => 'Black, white text',
            self::Light => 'White, black text',
            self::TweetDark => 'Tweet, black',
            self::TweetLight => 'Tweet, white',
        };
    }

    public function design(string $authorName): CarouselDesign
    {
        return new CarouselDesign($this->layout(), Size::DEFAULT, $this->theme($authorName));
    }

    private function layout(): Layout
    {
        return match ($this) {
            self::Dark, self::Light => Layout::Minimal,
            self::TweetDark, self::TweetLight => Layout::Tweet,
        };
    }

    private function theme(string $authorName): CarouselTheme
    {
        return match ($this) {
            self::Dark => new CarouselTheme(background: '#000000', text: '#FFFFFF', accent: '#FFFFFF', authorName: $authorName),
            self::Light => new CarouselTheme(background: '#FFFFFF', text: '#000000', accent: '#000000', authorName: $authorName),
            self::TweetDark => new CarouselTheme(background: '#000000', text: '#FFFFFF', accent: self::X_BLUE, authorName: $authorName),
            self::TweetLight => new CarouselTheme(background: '#FFFFFF', text: '#0F1419', accent: self::X_BLUE, authorName: $authorName),
        };
    }
}
