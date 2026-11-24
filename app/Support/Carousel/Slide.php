<?php

declare(strict_types=1);

namespace App\Support\Carousel;

/**
 * One slide: a heading and an optional body. The body keeps the writer's line breaks; a blank
 * line starts a paragraph, lines starting with "- ", "• " or "1. " become a list, and
 * **double asterisks** highlight words (CarouselText).
 */
final readonly class Slide
{
    public const int HEADING_MAX = 160;

    public const int BODY_MAX = 900;

    public const int MIN_SLIDES = 2;

    public const int MAX_SLIDES = 15;

    public function __construct(
        public string $heading,
        public string $body = '',
    ) {}

    /**
     * @param  list<array<string, mixed>>  $slides  validated slides
     * @return list<self>
     */
    public static function listFrom(array $slides): array
    {
        return array_values(array_map(
            fn (array $slide): self => new self(trim((string) data_get($slide, 'heading', '')), trim((string) data_get($slide, 'body', ''))),
            $slides,
        ));
    }

    /**
     * @return array{heading: string, body: string}
     */
    public function toArray(): array
    {
        return ['heading' => $this->heading, 'body' => $this->body];
    }
}
