<?php

declare(strict_types=1);

namespace App\Support\Carousel;

use Illuminate\Support\Str;

/**
 * Turns a slide's plain text into safe HTML blocks. Every character is escaped first; only
 * the markup made here (paragraphs, lists, line breaks and <strong> for **words**) is HTML.
 */
final class CarouselText
{
    private const string BULLET = '/^\s*(?:[-•→*])\s+(.*)$/u';

    private const string NUMBERED = '/^\s*\d+[.)]\s+(.*)$/u';

    /**
     * @return list<array{type: 'p'|'ul'|'ol', html: string, items: list<string>}>
     */
    public static function blocks(string $text): array
    {
        $paragraphs = preg_split('/\n\s*\n/u', str_replace("\r\n", "\n", trim($text))) ?: [];

        return array_values(array_map(
            fn (string $paragraph): array => self::block($paragraph),
            array_filter($paragraphs, fn (string $paragraph): bool => trim($paragraph) !== ''),
        ));
    }

    /** One line of text with **highlights**, escaped. */
    public static function inline(string $text): string
    {
        $escaped = e(trim($text));

        return (string) preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $escaped);
    }

    /**
     * @return array{type: 'p'|'ul'|'ol', html: string, items: list<string>}
     */
    private static function block(string $paragraph): array
    {
        $lines = array_values(array_filter(explode("\n", $paragraph), fn (string $line): bool => trim($line) !== ''));

        if (self::allMatch($lines, self::BULLET)) {
            return ['type' => 'ul', 'html' => '', 'items' => self::items($lines, self::BULLET)];
        }

        if (self::allMatch($lines, self::NUMBERED)) {
            return ['type' => 'ol', 'html' => '', 'items' => self::items($lines, self::NUMBERED)];
        }

        $html = collect($lines)->map(fn (string $line): string => self::inline($line))->implode('<br>');

        return ['type' => 'p', 'html' => $html, 'items' => []];
    }

    /**
     * @param  list<string>  $lines
     */
    private static function allMatch(array $lines, string $pattern): bool
    {
        if ($lines === []) {
            return false;
        }

        return collect($lines)->every(fn (string $line): bool => preg_match($pattern, $line) === 1);
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private static function items(array $lines, string $pattern): array
    {
        return array_map(
            fn (string $line): string => self::inline((string) preg_replace($pattern, '$1', $line)),
            $lines,
        );
    }

    /** Plain text of a heading for a file name. */
    public static function slug(string $text): string
    {
        return Str::limit(Str::slug($text), 60, '');
    }
}
