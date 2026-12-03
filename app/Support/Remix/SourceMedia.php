<?php

declare(strict_types=1);

namespace App\Support\Remix;

use App\Enums\Media\Type;

/**
 * One image or video of a source post, as the network serves it. `url` is null for a video
 * the network only streams (Bluesky's HLS): its poster frame is imported instead. `alt` is the
 * author's own description, when the network gives one.
 */
final readonly class SourceMedia
{
    public function __construct(
        public Type $type,
        public ?string $url,
        public ?string $posterUrl = null,
        public string $alt = '',
    ) {}
}
