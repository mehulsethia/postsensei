<?php

declare(strict_types=1);

namespace App\Support\Carousel;

use Illuminate\Support\Str;

/**
 * Turns an imported thread into slides: one slide per post, then a closing slide that credits
 * the author. A post's short first line, else its first sentence, becomes the heading and the
 * rest its body. Thread numbering ("1/", "(2/9)", 🧵) and trailing t.co links are dropped.
 * Posts past the slide limit are left out and counted, and a body past its limit is cut at a
 * sentence, so the user can see what did not fit.
 */
final readonly class ThreadSlides
{
    /** A line this short that leads a multi-line post reads as its heading (mirrors lib/carousel.ts). */
    private const int HEADING_LINE_MAX = 90;

    /** Posts that fit on slides: every slide but the closing one. */
    public const int POST_SLIDES = Slide::MAX_SLIDES - 1;

    /**
     * @param  list<Slide>  $slides
     */
    public function __construct(
        public array $slides,
        public int $postsLeftOut,
        public int $postsShortened,
    ) {}

    public static function from(ImportedThread $thread): self
    {
        $kept = array_slice($thread->posts, 0, self::POST_SLIDES);
        $shortened = 0;
        $slides = [];

        foreach ($kept as $post) {
            $slide = self::slide(self::clean($post->text));

            if ($slide === null) {
                $slides = self::photoOnPreviousSlide($slides, $post->imageId);

                continue;
            }

            if (mb_strlen($slide->body) > Slide::BODY_MAX) {
                $slide = new Slide($slide->heading, self::shorten($slide->body, Slide::BODY_MAX));
                $shortened++;
            }

            $slides[] = $slide->withImageId($post->imageId);
        }

        $slides[] = self::closing($thread);

        return new self($slides, max(0, count($thread->posts) - self::POST_SLIDES), $shortened);
    }

    /**
     * A post with a photo and no text gives its photo to the slide before it, when that one has
     * none: a slide needs a heading.
     *
     * @param  list<Slide>  $slides
     * @return list<Slide>
     */
    private static function photoOnPreviousSlide(array $slides, ?string $imageId): array
    {
        $last = array_key_last($slides);

        if ($last === null || blank($imageId) || filled($slides[$last]->imageId)) {
            return $slides;
        }

        $slides[$last] = $slides[$last]->withImageId($imageId);

        return $slides;
    }

    /**
     * A notice for the user when part of the thread did not fit, else null.
     */
    public function notice(): ?string
    {
        $parts = [];

        if ($this->postsLeftOut > 0) {
            $parts[] = trans_choice('carousels.import.left_out', $this->postsLeftOut, ['count' => $this->postsLeftOut, 'limit' => Slide::MAX_SLIDES]);
        }

        if ($this->postsShortened > 0) {
            $parts[] = trans_choice('carousels.import.shortened', $this->postsShortened, ['count' => $this->postsShortened]);
        }

        if ($parts === []) {
            return null;
        }

        return __('carousels.import.notice', ['parts' => Str::ucfirst(implode(', ', $parts))]);
    }

    /**
     * @return list<array{heading: string, body: string, image_id: string|null}>
     */
    public function toArray(): array
    {
        return array_map(fn (Slide $slide): array => $slide->toArray(), $this->slides);
    }

    public static function clean(string $text): string
    {
        $text = str_replace("\r\n", "\n", $text);
        $text = (string) preg_replace('~\s*https?://t\.co/\w+\s*$~u', '', $text);
        $text = (string) preg_replace_callback('~^\s*(?:🧵\s*)?\(?(\d{1,3})\s*/\s*(\d{0,3})\)?[.:)]?\s+~u', self::dropCounter(...), $text);
        $text = (string) preg_replace_callback('~\s*\(?(\d{1,3})\s*/\s*(\d{1,3})\)?\s*$~u', self::dropCounter(...), $text);
        $text = (string) preg_replace('~\s*(?:🧵|👇|⬇️|\(?thread\)?:?)\s*$~iu', '', $text);
        $text = (string) preg_replace('~^\s*(?:🧵|\(?thread\)?:?)\s*~iu', '', $text);
        $text = (string) preg_replace("~\n{3,}~", "\n\n", $text);

        return trim($text);
    }

    /**
     * Drops a thread counter ("3/", "3/10") but keeps a figure like "24/7", whose first number
     * is past its second.
     *
     * @param  array<int, string>  $match
     */
    private static function dropCounter(array $match): string
    {
        if (filled($match[2]) && (int) $match[1] > (int) $match[2]) {
            return $match[0];
        }

        return '';
    }

    private static function slide(string $text): ?Slide
    {
        if (blank($text)) {
            return null;
        }

        $multiLine = str_contains($text, "\n");
        $first = trim(Str::before($text, "\n"));

        if (mb_strlen($first) <= self::HEADING_LINE_MAX) {
            return new Slide($first, trim(Str::after($text, $first)));
        }

        if (preg_match('/^(.+?[.!?:])(?:\s+|$)(.*)$/su', $text, $match) === 1 && mb_strlen($match[1]) <= Slide::HEADING_MAX) {
            return new Slide(trim($match[1]), trim($match[2]));
        }

        if (! $multiLine && mb_strlen($first) <= Slide::HEADING_MAX) {
            return new Slide($first);
        }

        $heading = Str::limit($text, Slide::HEADING_MAX - 1, '', preserveWords: true);

        return new Slide("{$heading}…", '…'.ltrim(mb_substr($text, mb_strlen($heading))));
    }

    /** Cuts a body at the last sentence that fits, else at a word, and marks the cut. */
    private static function shorten(string $body, int $max): string
    {
        $cut = mb_substr($body, 0, $max - 1);

        if (preg_match('/^(.*[.!?])\s/su', $cut, $match) === 1 && mb_strlen($match[1]) > $max / 2) {
            return "{$match[1]} …";
        }

        return Str::limit($body, $max - 1, '', preserveWords: true).'…';
    }

    private static function closing(ImportedThread $thread): Slide
    {
        $heading = Str::limit(__('carousels.import.closing_heading', ['name' => $thread->authorName]), Slide::HEADING_MAX, '…');

        return new Slide($heading, __('carousels.import.closing_body', ['handle' => $thread->authorHandle, 'network' => $thread->source->label()]));
    }
}
