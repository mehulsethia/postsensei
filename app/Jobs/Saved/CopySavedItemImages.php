<?php

declare(strict_types=1);

namespace App\Jobs\Saved;

use App\Actions\Remix\ImportSourceMedia;
use App\Enums\Media\Type;
use App\Models\SavedItem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Imagick;
use ImagickException;

/**
 * Copies the image a saved item's card shows (its first media entry, when that is an image) to
 * the app's disk: Instagram, LinkedIn and Threads image links expire within days. The copy is a
 * JPEG preview at most `PREVIEW_WIDTH` wide, which keeps Saved to a few dozen kilobytes a post;
 * "View original" shows the post in full from its network. Other images and videos keep their
 * link. An image that cannot be fetched or read keeps its original link and no copy.
 */
class CopySavedItemImages implements ShouldQueue
{
    use Queueable;

    public const int PREVIEW_WIDTH = 600;

    private const int PREVIEW_QUALITY = 80;

    public int $tries = 3;

    public function __construct(public SavedItem $item) {}

    public function handle(): void
    {
        $item = $this->item->fresh();

        if ($item === null) {
            return;
        }

        $media = $item->media ?? [];
        $first = data_get($media, 0);

        if (! is_array($first)) {
            return;
        }

        $copied = $this->copy($item, $first);

        if ($copied === $first) {
            return;
        }

        $media[0] = $copied;
        $item->forceFill(['media' => $media])->saveQuietly();
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function copy(SavedItem $item, array $entry): array
    {
        if (data_get($entry, 'type') !== Type::Image->value) {
            return $entry;
        }

        if (filled(data_get($entry, 'stored_path'))) {
            return $entry;
        }

        $file = ImportSourceMedia::download((string) data_get($entry, 'url'), Type::Image);

        if ($file === null) {
            return $entry;
        }

        $preview = $this->preview($file['bytes']);

        if ($preview === null) {
            return $entry;
        }

        $path = "{$item->storageDirectory()}/1.jpg";
        Storage::put($path, $preview, 'public');

        return [...$entry, 'stored_path' => $path];
    }

    /** The image as a JPEG no wider than the preview width, never enlarged, without metadata. */
    private function preview(string $bytes): ?string
    {
        try {
            $image = new Imagick;
            $image->readImageBlob($bytes);
            $image->setIteratorIndex(0);
            $image->setImageBackgroundColor('white');
            $flat = $image->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);

            if ($flat->getImageWidth() > self::PREVIEW_WIDTH) {
                $flat->thumbnailImage(self::PREVIEW_WIDTH, 0);
            }

            $flat->stripImage();
            $flat->setImageFormat('jpeg');
            $flat->setImageCompressionQuality(self::PREVIEW_QUALITY);

            return $flat->getImageBlob();
        } catch (ImagickException) {
            return null;
        }
    }
}
