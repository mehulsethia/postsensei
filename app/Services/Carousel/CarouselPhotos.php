<?php

declare(strict_types=1);

namespace App\Services\Carousel;

use App\Enums\Carousel\ThreadSource;
use App\Enums\Media\Type as MediaType;
use App\Models\Media;
use App\Models\Workspace;
use App\Services\Http\SafeHttpFetcher;
use App\Support\Carousel\CarouselDesign;
use App\Support\Carousel\Slide;
use finfo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use Imagick;
use Throwable;

/**
 * Photos on carousel slides. A slide names an image of the workspace (a temporary upload or the
 * media library) and the slide document draws it from a data URI, since the document may load
 * nothing (DECISIONS.md 016). The image is scaled to fit a slide and re-encoded here, which also
 * drops its metadata, and the result is cached so the live preview does not redo it.
 */
class CarouselPhotos
{
    public function __construct(private readonly SafeHttpFetcher $fetcher) {}

    /** The longest side a photo is drawn at: wider than a slide, so it stays sharp. */
    private const int MAX_SIDE = 1400;

    private const int CACHE_MINUTES = 30;

    /** Images a slide may use: the workspace's own uploads and library files. */
    public static function query(Workspace $workspace): Builder
    {
        return Media::query()
            ->where('mediable_type', $workspace->getMorphClass())
            ->where('mediable_id', $workspace->getKey())
            ->whereIn('collection', [Media::COLLECTION_UPLOADS, Media::COLLECTION_LIBRARY])
            ->where('type', MediaType::Image);
    }

    /**
     * The slides with their photos read. An id the workspace does not own, or a file that cannot
     * be read, leaves the slide without a photo.
     *
     * @param  list<Slide>  $slides
     * @return list<Slide>
     */
    public function attach(Workspace $workspace, array $slides): array
    {
        $ids = array_values(array_unique(array_filter(array_map(fn (Slide $slide): ?string => $slide->imageId, $slides))));

        if ($ids === []) {
            return $slides;
        }

        $media = self::query($workspace)->whereKey($ids)->get()->keyBy('id');

        return array_map(function (Slide $slide) use ($media): Slide {
            $row = $media->get((string) $slide->imageId);

            if (! $row instanceof Media) {
                return $slide->withPhoto(null);
            }

            return $slide->withPhoto($this->dataUri($row));
        }, $slides);
    }

    /**
     * The design with its author's profile photo read. An id the workspace does not own, or a
     * file that cannot be read, leaves the initials disc.
     */
    public function withAvatar(Workspace $workspace, CarouselDesign $design): CarouselDesign
    {
        if (blank($design->theme->authorAvatarId)) {
            return $design;
        }

        $media = self::query($workspace)->find($design->theme->authorAvatarId);

        if (! $media instanceof Media) {
            return $design;
        }

        return $design->withTheme($design->theme->withAvatar($this->dataUri($media)));
    }

    /**
     * Copies a thread's photo, or its author's profile photo, into a temporary upload of the
     * workspace. Only https URLs on the source's media hosts are fetched, through the
     * SSRF-guarded fetcher, and only real images are kept. Returns null when the photo cannot be
     * copied; the slide then has none.
     */
    public function copyFromNetwork(Workspace $workspace, string $url, ThreadSource $source, string $name): ?Media
    {
        if (! $this->isAllowedHost($url, $source)) {
            return null;
        }

        return $this->store($workspace, $this->fetcher->tryGetBody($url, MediaType::Image->maxSizeInBytes()), $name);
    }

    /**
     * Copies an image the app already stored (a connected channel's avatar) into a temporary
     * upload of the workspace, so a slide can name it like any other photo.
     */
    public function copyFromStorage(Workspace $workspace, string $path, string $name): ?Media
    {
        try {
            $bytes = Storage::disk(config('filesystems.avatars'))->get($path);
        } catch (Throwable) {
            return null;
        }

        if (is_string($bytes) && strlen($bytes) > MediaType::Image->maxSizeInBytes()) {
            return null;
        }

        return $this->store($workspace, $bytes, $name);
    }

    /** Keeps the bytes as an upload when they are a real image; null otherwise. */
    private function store(Workspace $workspace, ?string $bytes, string $name): ?Media
    {
        if (blank($bytes)) {
            return null;
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        if (! is_string($mimeType) || ! in_array($mimeType, MediaType::Image->allowedMimeTypes(), true)) {
            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'carousel-photo-');
        File::put($path, $bytes);

        try {
            $extension = Str::after($mimeType, '/');

            return $workspace->addMediaFromPath($path, "{$name}.{$extension}", Media::COLLECTION_UPLOADS, ['source' => 'carousel_photo'], mimeType: $mimeType);
        } catch (Throwable) {
            return null;
        } finally {
            File::delete($path);
        }
    }

    private function isAllowedHost(string $url, ThreadSource $source): bool
    {
        try {
            $uri = Uri::of($url);
        } catch (Throwable) {
            return false;
        }

        if ($uri->scheme() !== 'https') {
            return false;
        }

        $host = strtolower((string) $uri->host());

        foreach ((array) config("carousels.photo_hosts.{$source->value}", []) as $allowed) {
            if ($host === $allowed || Str::endsWith($host, ".{$allowed}")) {
                return true;
            }
        }

        return false;
    }

    public function dataUri(Media $media): ?string
    {
        return Cache::remember("carousel-photo:{$media->id}:{$media->size}", now()->addMinutes(self::CACHE_MINUTES), fn (): ?string => $this->encode($media));
    }

    private function encode(Media $media): ?string
    {
        try {
            $bytes = Storage::get($media->path);

            if (blank($bytes)) {
                return null;
            }

            $image = new Imagick;
            $image->readImageBlob($bytes);
            $image = $image->coalesceImages()->getImage();
            $image->autoOrient();

            if (max($image->getImageWidth(), $image->getImageHeight()) > self::MAX_SIDE) {
                $image->thumbnailImage(self::MAX_SIDE, self::MAX_SIDE, true);
            }

            $image->stripImage();
            $format = $this->outputFormat($image);
            $image->setImageFormat($format);

            if ($format === 'jpeg') {
                $image->setImageCompressionQuality(85);
            }

            $encoded = base64_encode($image->getImageBlob());
            $image->clear();

            return "data:image/{$format};base64,{$encoded}";
        } catch (Throwable) {
            return null;
        }
    }

    /** PNG keeps transparency; everything else becomes a JPEG. */
    private function outputFormat(Imagick $image): string
    {
        if ($image->getImageAlphaChannel()) {
            return 'png';
        }

        return 'jpeg';
    }
}
