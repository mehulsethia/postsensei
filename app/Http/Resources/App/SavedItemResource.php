<?php

declare(strict_types=1);

namespace App\Http\Resources\App;

use App\Models\SavedItem;
use App\Support\Saved\SavedEmbed;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A saved post for Create > Saved. Images point at their stored copy when there is one, and
 * `embed_url` is the network's official embed of the post ("View original"), when it has one.
 *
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
            'network_label' => $this->network->label(),
            'url' => $this->source_url,
            'embed_url' => SavedEmbed::url($this->network, $this->source_url),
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
