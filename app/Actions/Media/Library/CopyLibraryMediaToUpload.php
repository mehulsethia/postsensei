<?php

declare(strict_types=1);

namespace App\Actions\Media\Library;

use App\Enums\Media\Source;
use App\Models\Media;
use App\Models\Workspace;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * "Use in post": a post owns its own copy of every file (spec 7.2), so a library file goes to
 * the composer as a fresh temporary upload. The item carries `source: library` and the library
 * file's id, which survive the post's own copy, so the library can tell where a file is used.
 */
class CopyLibraryMediaToUpload
{
    /**
     * @return array{media: Media, source: string, source_meta: array{library_asset_id: string}}
     */
    public static function execute(Workspace $workspace, Media $asset): array
    {
        $path = 'medias/'.Str::uuid().'.'.self::extension($asset);

        Storage::copy($asset->path, $path);

        $copy = $workspace->media()->create([
            'group_id' => (string) Str::uuid(),
            'collection' => Media::COLLECTION_UPLOADS,
            'type' => $asset->type,
            'path' => $path,
            'original_filename' => $asset->original_filename,
            'mime_type' => $asset->mime_type,
            'size' => $asset->size,
            'order' => 0,
            'meta' => [...($asset->meta ?? []), 'copied_from' => $asset->id],
        ]);
        $copy->issueUploadToken();

        return [
            'media' => $copy,
            'source' => Source::Library->value,
            'source_meta' => ['library_asset_id' => $asset->id],
        ];
    }

    /** The file's extension, from its name, else from where it is stored. */
    private static function extension(Media $asset): string
    {
        $extension = File::extension((string) $asset->original_filename);

        if (filled($extension)) {
            return $extension;
        }

        return Str::afterLast($asset->path, '.');
    }
}
