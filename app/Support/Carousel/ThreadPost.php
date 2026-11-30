<?php

declare(strict_types=1);

namespace App\Support\Carousel;

/**
 * One post of an imported thread: its text and its first photo. `photoUrl` is where the network
 * serves the photo; `imageId` is the workspace upload it was copied into, set by ImportThread.
 */
final readonly class ThreadPost
{
    public function __construct(
        public string $text,
        public ?string $photoUrl = null,
        public ?string $imageId = null,
    ) {}

    public function withImageId(?string $imageId): self
    {
        return new self($this->text, $this->photoUrl, $imageId);
    }
}
