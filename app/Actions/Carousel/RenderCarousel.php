<?php

declare(strict_types=1);

namespace App\Actions\Carousel;

use App\Enums\Carousel\Format;
use App\Models\Media;
use App\Models\Workspace;
use App\Services\Carousel\CarouselPhotos;
use App\Services\Carousel\CarouselRenderer;
use App\Support\Carousel\CarouselDesign;
use App\Support\Carousel\CarouselText;
use App\Support\Carousel\Slide;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Renders a carousel and keeps the files as temporary uploads of the workspace, ready to attach
 * to a post (composer draft, AppendPostMedia) like any other upload. Unused uploads expire with
 * the usual temporary-upload pruning.
 */
class RenderCarousel
{
    /**
     * @param  list<Slide>  $slides
     * @return list<Media>
     */
    public static function execute(Workspace $workspace, CarouselDesign $design, array $slides, Format $format): array
    {
        $photos = app(CarouselPhotos::class);
        $design = $photos->withAvatar($workspace, $design);
        $slides = $photos->attach($workspace, $slides);
        $directory = storage_path('framework/carousels/'.Str::uuid());
        File::ensureDirectoryExists($directory);

        try {
            $paths = app(CarouselRenderer::class)->render($directory, $design, $slides, $format);
            $name = self::baseName($slides);

            return array_map(fn (string $path, int $index): Media => self::store($workspace, $path, self::filename($name, $format, $index, count($paths)), $format), $paths, array_keys($paths));
        } finally {
            File::deleteDirectory($directory);
        }
    }

    private static function store(Workspace $workspace, string $path, string $filename, Format $format): Media
    {
        $media = $workspace->addMediaFromPath($path, $filename, Media::COLLECTION_UPLOADS, ['source' => 'carousel'], mimeType: $format->mimeType());
        $media->issueUploadToken();

        return $media;
    }

    /**
     * @param  list<Slide>  $slides
     */
    private static function baseName(array $slides): string
    {
        $slug = CarouselText::slug($slides[0]->heading);

        if (blank($slug)) {
            return 'carousel';
        }

        return "carousel-{$slug}";
    }

    private static function filename(string $name, Format $format, int $index, int $count): string
    {
        if ($format === Format::Pdf) {
            return "{$name}.pdf";
        }

        return sprintf('%s-%02d-of-%02d.png', $name, $index + 1, $count);
    }
}
