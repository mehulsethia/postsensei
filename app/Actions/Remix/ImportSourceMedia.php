<?php

declare(strict_types=1);

namespace App\Actions\Remix;

use App\Enums\Media\Type;
use App\Models\Media;
use App\Models\Workspace;
use App\Services\Http\SafeHttpFetcher;
use App\Support\Remix\SourceMedia;
use App\Support\Remix\SourcePost;
use finfo;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Imagick;
use Throwable;

/**
 * Copies a source post's media into temporary uploads of the workspace, so the user sees it in
 * its original form and can take it into the composer. Unused uploads are pruned like any
 * other. Every file is fetched through the SSRF-guarded fetcher, kept only when its bytes are an
 * allowed image or video type, and capped at the app's media size limits. A video the network
 * only streams brings its poster frame instead.
 */
class ImportSourceMedia
{
    public const int MAX_IMAGES = 4;

    public const int MAX_VIDEOS = 1;

    /** A source video is read into memory to check its type, so it gets a tighter cap than uploads. */
    public const int MAX_VIDEO_BYTES = 50 * 1024 * 1024;

    /**
     * @return list<array{media: Media, original_type: string}>
     */
    public static function execute(Workspace $workspace, SourcePost $post): array
    {
        $imported = [];
        $images = 0;
        $videos = 0;

        foreach ($post->media as $index => $item) {
            $file = self::file($item);

            if ($file === null) {
                continue;
            }

            [$url, $type] = $file;

            if ($type === Type::Video && $videos >= self::MAX_VIDEOS) {
                continue;
            }

            if ($type === Type::Image && $images >= self::MAX_IMAGES) {
                continue;
            }

            $media = self::store($workspace, $url, $type, "{$post->network->value}-".($index + 1), $post);

            if ($media === null) {
                continue;
            }

            $imported[] = ['media' => $media, 'original_type' => $item->type->value];

            if ($type === Type::Video) {
                $videos++;
            } else {
                $images++;
            }
        }

        return $imported;
    }

    /**
     * What to download for one item: the file, or a streamed video's poster as an image.
     *
     * @return array{0: string, 1: Type}|null
     */
    private static function file(SourceMedia $item): ?array
    {
        if (filled($item->url)) {
            return [(string) $item->url, $item->type];
        }

        if (filled($item->posterUrl)) {
            return [(string) $item->posterUrl, Type::Image];
        }

        return null;
    }

    /**
     * WebP and PNG photos become JPEG with Imagick before they are stored. The app's own image
     * step would convert them with GD, whose memory counts against PHP's limit: a 2400 × 2400
     * WebP, common on Bluesky, exhausts 128 MB. Transparent areas are flattened onto white.
     * GIFs stay as they are, since they may move.
     *
     * @return array{0: string, 1: string}
     */
    private static function asJpeg(string $bytes, string $mimeType): array
    {
        if (! in_array($mimeType, ['image/webp', 'image/png'], true) || ! extension_loaded('imagick')) {
            return [$bytes, $mimeType];
        }

        try {
            $image = new Imagick;
            $image->readImageBlob($bytes);
            $image->setImageBackgroundColor('white');
            $flat = $image->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
            $flat->setImageFormat('jpeg');
            $flat->setImageCompressionQuality(92);
            $jpeg = $flat->getImageBlob();
            $flat->clear();
            $image->clear();

            return [$jpeg, 'image/jpeg'];
        } catch (Throwable) {
            return [$bytes, $mimeType];
        }
    }

    private static function maxBytes(Type $type): int
    {
        if ($type === Type::Video) {
            return min(self::MAX_VIDEO_BYTES, $type->maxSizeInBytes());
        }

        return $type->maxSizeInBytes();
    }

    /**
     * Downloads one image or video through the SSRF-guarded fetcher: https only, within the size
     * cap, kept only when its bytes are an allowed type of `$type`. WebP and PNG come back as JPEG.
     *
     * @return array{bytes: string, mime_type: string}|null
     */
    public static function download(string $url, Type $type): ?array
    {
        if (! Str::startsWith($url, 'https://')) {
            return null;
        }

        $bytes = app(SafeHttpFetcher::class)->tryGetBody($url, self::maxBytes($type));

        if (blank($bytes)) {
            return null;
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        if (! is_string($mimeType) || ! in_array($mimeType, $type->allowedMimeTypes(), true)) {
            return null;
        }

        [$bytes, $mimeType] = self::asJpeg($bytes, $mimeType);

        return ['bytes' => $bytes, 'mime_type' => $mimeType];
    }

    private static function store(Workspace $workspace, string $url, Type $type, string $name, SourcePost $post): ?Media
    {
        $file = self::download($url, $type);

        if ($file === null) {
            return null;
        }

        ['bytes' => $bytes, 'mime_type' => $mimeType] = $file;
        $path = (string) tempnam(sys_get_temp_dir(), 'remix-media-');
        File::put($path, $bytes);

        try {
            $media = $workspace->addMediaFromPath($path, "{$name}.".Str::after($mimeType, '/'), Media::COLLECTION_UPLOADS, [
                'source' => 'remix',
                'source_url' => $post->url,
            ], mimeType: $mimeType);
            $media->issueUploadToken();

            return $media;
        } catch (Throwable) {
            return null;
        } finally {
            File::delete($path);
        }
    }
}
