<?php

declare(strict_types=1);

namespace App\Actions\Media\Library;

use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;

class StoreLibraryMedia
{
    /**
     * Keeps an uploaded file in the workspace's media library, in a folder when one is given.
     */
    public static function execute(Workspace $workspace, UploadedFile $file, ?MediaFolder $folder): Media
    {
        $media = $workspace->addMediaFromPath(
            (string) $file->getRealPath(),
            $file->getClientOriginalName(),
            Media::COLLECTION_LIBRARY,
            mimeType: $file->getMimeType(),
        );

        if ($folder !== null) {
            $media->forceFill(['media_folder_id' => $folder->id])->save();
        }

        return $media;
    }
}
