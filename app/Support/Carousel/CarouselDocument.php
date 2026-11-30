<?php

declare(strict_types=1);

namespace App\Support\Carousel;

/**
 * The HTML document of a carousel: every slide at its exact pixel size, one per printed page,
 * so headless Chrome prints the PDF and screenshots the images from the same markup. The
 * preview variant adds a gap and a backdrop between slides for the editor's iframe.
 */
final class CarouselDocument
{
    /**
     * @param  list<Slide>  $slides
     */
    public static function html(CarouselDesign $design, array $slides, bool $preview = false): string
    {
        $total = count($slides);

        return view('carousels.document', [
            'design' => $design,
            'theme' => $design->theme,
            'width' => $design->size->width(),
            'height' => $design->size->height(),
            'photoHeight' => $design->size->photoHeight(),
            'preview' => $preview,
            'slides' => array_map(fn (Slide $slide, int $index): array => [
                'number' => $index + 1,
                'total' => $total,
                'isCover' => $index === 0,
                'isLast' => $index === $total - 1,
                'heading' => CarouselText::inline($slide->heading),
                'headingSize' => self::withPhoto(self::headingSize($slide->heading, $index === 0), $slide),
                'blocks' => CarouselText::blocks($slide->body),
                'bodySize' => self::withPhoto(self::bodySize($slide->body), $slide),
                'tweetSize' => self::withPhoto(self::tweetSize("{$slide->heading}{$slide->body}"), $slide),
                'photo' => $slide->photo,
                'progress' => round(($index + 1) / $total * 100, 2),
            ], $slides, array_keys($slides)),
        ])->render();
    }

    /** A slide with a photo sets its text smaller, so text and photo both fit. */
    private static function withPhoto(int $size, Slide $slide): int
    {
        if (! $slide->hasPhoto()) {
            return $size;
        }

        return (int) round($size * 0.78);
    }

    /** Pixel size that keeps a heading inside its slide: shorter headings are set larger. */
    private static function headingSize(string $heading, bool $isCover): int
    {
        if ($isCover) {
            return self::stepFor(mb_strlen($heading), [30 => 112, 60 => 92, 100 => 74], 60);
        }

        return self::stepFor(mb_strlen($heading), [30 => 76, 60 => 62, 100 => 52], 44);
    }

    /** The Tweet layout sets heading and body as one text, like a post: shorter is larger. */
    private static function tweetSize(string $text): int
    {
        return self::stepFor(mb_strlen($text), [90 => 68, 180 => 60, 300 => 52, 480 => 44, 700 => 38], 32);
    }

    private static function bodySize(string $body): int
    {
        return self::stepFor(mb_strlen($body), [160 => 42, 320 => 36, 550 => 31], 27);
    }

    /**
     * The size of the first step whose length limit the text fits in, else the smallest size.
     *
     * @param  array<int, int>  $steps  length limit => pixel size, shortest limit first
     */
    private static function stepFor(int $length, array $steps, int $smallest): int
    {
        foreach ($steps as $limit => $size) {
            if ($length <= $limit) {
                return $size;
            }
        }

        return $smallest;
    }
}
