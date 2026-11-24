<?php

declare(strict_types=1);

namespace App\Enums\Carousel;

use App\Enums\Media\Type as MediaType;

/**
 * What a rendered carousel becomes. LinkedIn publishes a carousel as one PDF document;
 * Instagram, Threads and X publish it as separate images.
 */
enum Format: string
{
    case Pdf = 'pdf';
    case Images = 'images';

    public function label(): string
    {
        return match ($this) {
            self::Pdf => 'PDF document (LinkedIn)',
            self::Images => 'Images (Instagram, Threads, X)',
        };
    }

    /** The MIME type of each rendered file. */
    public function mimeType(): string
    {
        return match ($this) {
            self::Pdf => 'application/pdf',
            self::Images => 'image/png',
        };
    }

    /** The kind of media each rendered file is. */
    public function mediaType(): MediaType
    {
        return match ($this) {
            self::Pdf => MediaType::Document,
            self::Images => MediaType::Image,
        };
    }
}
