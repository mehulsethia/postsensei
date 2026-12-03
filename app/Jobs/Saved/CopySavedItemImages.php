<?php

declare(strict_types=1);

namespace App\Jobs\Saved;

use App\Actions\Remix\ImportSourceMedia;
use App\Enums\Media\Type;
use App\Models\SavedItem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Copies a saved item's images to the app's disk: Instagram, LinkedIn and Threads image links
 * expire within days. Videos keep their link and are only downloaded when the item is remixed.
 * An image that cannot be fetched keeps its original link and no copy.
 */
class CopySavedItemImages implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public SavedItem $item) {}

    public function handle(): void
    {
        $item = $this->item->fresh();

        if ($item === null) {
            return;
        }

        $media = collect($item->media ?? [])
            ->map(fn (array $entry, int $index): array => $this->copy($item, $entry, $index))
            ->values()
            ->all();

        $item->forceFill(['media' => $media])->saveQuietly();
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function copy(SavedItem $item, array $entry, int $index): array
    {
        if (data_get($entry, 'type') !== Type::Image->value || filled(data_get($entry, 'stored_path'))) {
            return $entry;
        }

        $file = ImportSourceMedia::download((string) data_get($entry, 'url'), Type::Image);

        if ($file === null) {
            return $entry;
        }

        $extension = Str::after($file['mime_type'], '/');
        $number = $index + 1;
        $path = "{$item->storageDirectory()}/{$number}.{$extension}";
        Storage::put($path, $file['bytes'], 'public');

        return [...$entry, 'stored_path' => $path];
    }
}
