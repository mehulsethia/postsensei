<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Enums\Media\Type as MediaType;
use App\Exceptions\Carousel\CarouselRenderException;
use App\Http\Requests\App\Carousel\DownloadCarouselRequest;
use App\Models\Media;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Downloads a rendered carousel: its PDF as is, or its slide images in one ZIP, in slide order.
 * Only carousel files of the current workspace are served.
 */
class CarouselDownloadController extends Controller
{
    public function __invoke(DownloadCarouselRequest $request): StreamedResponse|BinaryFileResponse
    {
        $ids = array_values((array) $request->validated('media'));
        $workspace = $request->user()->currentWorkspace;

        $files = Media::query()
            ->where('mediable_type', $workspace->getMorphClass())
            ->where('mediable_id', $workspace->getKey())
            ->where('collection', Media::COLLECTION_UPLOADS)
            ->where('meta->source', 'carousel')
            ->whereKey($ids)
            ->get()
            ->sortBy(fn (Media $media): int|false => array_search($media->id, $ids, true))
            ->values();

        abort_if($files->count() !== count($ids), 404);

        if ($files->count() === 1 && $files->first()->type === MediaType::Document) {
            return Storage::download($files->first()->path, (string) $files->first()->original_filename);
        }

        abort_unless($files->every(fn (Media $media): bool => $media->type === MediaType::Image), 404);

        return $this->zip($files);
    }

    /**
     * @param  Collection<int, Media>  $files
     */
    private function zip(Collection $files): BinaryFileResponse
    {
        $path = storage_path('framework/carousels/'.Str::uuid().'.zip');
        File::ensureDirectoryExists(dirname($path));
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE) !== true) {
            throw CarouselRenderException::failed("Couldn't create the ZIP file.");
        }

        foreach ($files as $media) {
            $zip->addFromString((string) $media->original_filename, (string) Storage::get($media->path));
        }

        $zip->close();

        return response()->download($path, $this->zipName($files->first()))->deleteFileAfterSend();
    }

    /** The images' shared name: "carousel-hiring-01-of-08.png" becomes "carousel-hiring.zip". */
    private function zipName(Media $first): string
    {
        $name = (string) preg_replace('/-\d+-of-\d+\.png$/', '', (string) $first->original_filename);

        if (blank($name)) {
            return 'carousel.zip';
        }

        return "{$name}.zip";
    }
}
