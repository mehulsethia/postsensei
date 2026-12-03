<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Models\SavedItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SavedItem
 */
class SavedItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'network' => $this->network->value,
            'url' => $this->source_url,
            'author_name' => $this->author_name,
            'author_handle' => $this->author_handle,
            'text' => $this->text,
            'media' => collect($this->media ?? [])->map(fn (array $entry): array => [
                'type' => data_get($entry, 'type'),
                'url' => $this->mediaUrl($entry),
                'poster_url' => data_get($entry, 'poster_url'),
                'alt' => (string) data_get($entry, 'alt', ''),
            ])->values()->all(),
            'posted_at' => $this->posted_at?->toISOString(),
            'saved_at' => $this->created_at->toISOString(),
            'captured_via' => $this->captured_via->value,
            'idea_id' => $this->idea_id,
        ];
    }
}
