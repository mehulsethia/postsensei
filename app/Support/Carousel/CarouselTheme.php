<?php

declare(strict_types=1);

namespace App\Support\Carousel;

use App\Enums\Carousel\Font;

/**
 * The look of a carousel template: colors, type and the author line. Stored as the template's
 * `theme` JSON; a missing key falls back to the PostSensei defaults, so an older row
 * keeps rendering when a key is added.
 */
final readonly class CarouselTheme
{
    public const string DEFAULT_BACKGROUND = '#FAF9F6';

    public const string DEFAULT_TEXT = '#161616';

    public const string DEFAULT_ACCENT = '#D4F53C';

    public function __construct(
        public string $background = self::DEFAULT_BACKGROUND,
        public string $text = self::DEFAULT_TEXT,
        public string $accent = self::DEFAULT_ACCENT,
        public Font $font = Font::Sans,
        public string $authorName = '',
        public string $authorHandle = '',
        public bool $showAuthor = true,
        public bool $showPageNumbers = true,
        public bool $showSwipeHint = true,
        public string $authorAvatarId = '',
        public bool $authorVerified = false,
        public ?string $authorAvatar = null,
    ) {}

    /**
     * @param  array<string, mixed>  $theme
     */
    public static function fromArray(array $theme): self
    {
        return new self(
            background: self::color(data_get($theme, 'background'), self::DEFAULT_BACKGROUND),
            text: self::color(data_get($theme, 'text'), self::DEFAULT_TEXT),
            accent: self::color(data_get($theme, 'accent'), self::DEFAULT_ACCENT),
            font: Font::tryFrom((string) data_get($theme, 'font', '')) ?? Font::Sans,
            authorName: (string) data_get($theme, 'author_name', ''),
            authorHandle: (string) data_get($theme, 'author_handle', ''),
            showAuthor: (bool) data_get($theme, 'show_author', true),
            showPageNumbers: (bool) data_get($theme, 'show_page_numbers', true),
            showSwipeHint: (bool) data_get($theme, 'show_swipe_hint', true),
            authorAvatarId: (string) data_get($theme, 'author_avatar_id', ''),
            authorVerified: (bool) data_get($theme, 'author_verified', false),
        );
    }

    /**
     * The same look signed by someone else: an imported thread credits its author, with their
     * profile photo (a workspace image id) and their verified badge.
     */
    public function withAuthor(string $name, string $handle, string $avatarId = '', bool $verified = false): self
    {
        return new self(
            background: $this->background,
            text: $this->text,
            accent: $this->accent,
            font: $this->font,
            authorName: $name,
            authorHandle: $handle,
            showAuthor: true,
            showPageNumbers: $this->showPageNumbers,
            showSwipeHint: $this->showSwipeHint,
            authorAvatarId: $avatarId,
            authorVerified: $verified,
        );
    }

    /**
     * The same look with the author's profile photo read: a data URI set only by CarouselPhotos
     * once `authorAvatarId` is resolved in the workspace, never taken from a request.
     */
    public function withAvatar(?string $avatar): self
    {
        return new self(
            background: $this->background,
            text: $this->text,
            accent: $this->accent,
            font: $this->font,
            authorName: $this->authorName,
            authorHandle: $this->authorHandle,
            showAuthor: $this->showAuthor,
            showPageNumbers: $this->showPageNumbers,
            showSwipeHint: $this->showSwipeHint,
            authorAvatarId: $this->authorAvatarId,
            authorVerified: $this->authorVerified,
            authorAvatar: $avatar,
        );
    }

    /** The pattern every stored color matches; anything else falls back to the default. */
    public const string COLOR_PATTERN = '/^#[0-9A-Fa-f]{6}$/';

    /**
     * Colors are written into the slide's CSS, so only a #RRGGBB value is ever used.
     */
    private static function color(mixed $value, string $fallback): string
    {
        if (is_string($value) && preg_match(self::COLOR_PATTERN, $value) === 1) {
            return strtoupper($value);
        }

        return $fallback;
    }

    /**
     * @return array{background: string, text: string, accent: string, font: string, author_name: string, author_handle: string, show_author: bool, show_page_numbers: bool, show_swipe_hint: bool, author_avatar_id: string, author_verified: bool}
     */
    public function toArray(): array
    {
        return [
            'background' => $this->background,
            'text' => $this->text,
            'accent' => $this->accent,
            'font' => $this->font->value,
            'author_name' => $this->authorName,
            'author_handle' => $this->authorHandle,
            'show_author' => $this->showAuthor,
            'show_page_numbers' => $this->showPageNumbers,
            'show_swipe_hint' => $this->showSwipeHint,
            'author_avatar_id' => $this->authorAvatarId,
            'author_verified' => $this->authorVerified,
        ];
    }

    /** Ink or white, whichever reads better on the accent color. */
    public function onAccent(): string
    {
        return self::readableOn($this->accent);
    }

    public function hasAuthor(): bool
    {
        if (! $this->showAuthor) {
            return false;
        }

        return filled($this->authorName) || filled($this->authorHandle);
    }

    /** Up to two initials of the author's name, for the avatar disc. */
    public function initials(): string
    {
        return collect(preg_split('/\s+/u', trim($this->authorName)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }

    /**
     * WCAG relative luminance decides between ink and white text on a #RRGGBB color.
     */
    public static function readableOn(string $hex): string
    {
        $channels = array_map(
            fn (string $pair): float => self::linear(hexdec($pair) / 255),
            str_split(ltrim($hex, '#'), 2),
        );
        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        if ($luminance > 0.4) {
            return self::DEFAULT_TEXT;
        }

        return '#FFFFFF';
    }

    private static function linear(float $channel): float
    {
        if ($channel <= 0.03928) {
            return $channel / 12.92;
        }

        return (($channel + 0.055) / 1.055) ** 2.4;
    }
}
