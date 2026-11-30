<?php

declare(strict_types=1);

namespace App\Http\Resources\App;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Media
 */
class LibraryMediaResource extends JsonResource
{
    /**
     * @param  array<string, array{posts: int, status: string}>  $usage
     */
    public function __construct(Media $resource, private readonly array $usage = [])
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'type' => $this->type->value,
            'mime_type' => $this->mime_type,
            'name' => $this->original_filename,
            'size' => $this->size,
            'alt_text' => data_get($this->meta, 'alt_text'),
            'width' => data_get($this->meta, 'width'),
            'height' => data_get($this->meta, 'height'),
            'folder_id' => $this->media_folder_id,
            'favorite' => $this->favorited_at !== null,
            'created_at' => $this->created_at?->toISOString(),
            'usage' => data_get($this->usage, $this->id),
        ];
    }
}
