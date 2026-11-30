<?php

declare(strict_types=1);

namespace App\Support\Carousel;

/**
 * One slide: a heading, an optional body and an optional photo. The body keeps the writer's line
 * breaks; a blank line starts a paragraph, lines starting with "- ", "• " or "1. " become a list,
 * and **double asterisks** highlight words (CarouselText).
 *
 * The photo is named by `imageId`, an image of the workspace (a temporary upload or the media
 * library). `photo` is its data URI, set only by CarouselPhotos once the id is resolved in the
 * workspace, never taken from a request: the slide document loads nothing, so an image can only
 * be drawn from bytes the app read itself.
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
        public ?string $imageId = null,
        public ?string $photo = null,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $slides  validated slides
     * @return list<self>
     */
    public static function listFrom(array $slides): array
    {
        return array_values(array_map(
            fn (array $slide): self => new self(
                trim((string) data_get($slide, 'heading', '')),
                trim((string) data_get($slide, 'body', '')),
                self::imageIdOf($slide),
            ),
            $slides,
        ));
    }

    public function withPhoto(?string $photo): self
    {
        return new self($this->heading, $this->body, $this->imageId, $photo);
    }

    public function withImageId(?string $imageId): self
    {
        return new self($this->heading, $this->body, $imageId);
    }

    public function hasPhoto(): bool
    {
        return filled($this->photo);
    }

    /**
     * @return array{heading: string, body: string, image_id: string|null}
     */
    public function toArray(): array
    {
        return ['heading' => $this->heading, 'body' => $this->body, 'image_id' => $this->imageId];
    }

    /**
     * @param  array<string, mixed>  $slide
     */
    private static function imageIdOf(array $slide): ?string
    {
        $imageId = data_get($slide, 'image_id');

        if (blank($imageId)) {
            return null;
        }

        return (string) $imageId;
    }
}
