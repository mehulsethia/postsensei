<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Media\Type;
use App\Enums\Saved\CaptureSource;
use App\Support\Remix\SourceMedia;
use App\Support\Remix\SourcePost;
use Database\Factories\SavedItemFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A post someone published elsewhere that a member saved to Create > Saved (DECISIONS.md 027):
 * as captured, untrusted. `media` holds `{type, url, poster_url, alt, stored_path}` entries;
 * `stored_path` is the copy on the app's disk, made because network image links expire.
 */
class SavedItem extends Model
{
    /** @use HasFactory<SavedItemFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'network',
        'source_url',
        'url_hash',
        'author_name',
        'author_handle',
        'text',
        'media',
        'posted_at',
        'captured_via',
        'idea_id',
    ];

    protected function casts(): array
    {
        return [
            'network' => SourceNetwork::class,
            'captured_via' => CaptureSource::class,
            'media' => 'array',
            'posted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (SavedItem $item): void {
            $item->deleteStoredMedia();
        });
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function idea(): BelongsTo
    {
        return $this->belongsTo(Idea::class);
    }

    /** Deletes the stored copies of this item's images (the media entries are left as they are). */
    public function deleteStoredMedia(): void
    {
        $paths = collect($this->media ?? [])->pluck('stored_path')->filter()->values()->all();

        if (filled($paths)) {
            Storage::delete($paths);
        }
    }

    /** Where the stored copies of this item's images live. */
    public function storageDirectory(): string
    {
        return "saved/{$this->workspace_id}/{$this->id}";
    }

    /**
     * The link to show or fetch for one media entry: the stored copy when there is one.
     *
     * @param  array<string, mixed>  $entry
     */
    public function mediaUrl(array $entry): ?string
    {
        $storedPath = data_get($entry, 'stored_path');

        if (filled($storedPath)) {
            return Storage::url((string) $storedPath);
        }

        return data_get($entry, 'url');
    }

    /** The item as a Remix source, its images read from the stored copies. */
    public function toSourcePost(): SourcePost
    {
        $media = collect($this->media ?? [])
            ->map(fn (array $entry): SourceMedia => new SourceMedia(
                Type::from((string) data_get($entry, 'type')),
                $this->mediaUrl($entry),
                data_get($entry, 'poster_url'),
                (string) data_get($entry, 'alt', ''),
            ))
            ->values()
            ->all();

        return SourcePost::make($this->network, $this->source_url, $this->author_name, $this->author_handle, $this->text, $media);
    }
}
