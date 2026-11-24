<?php

declare(strict_types=1);

namespace App\Http\Resources\App;

use App\Models\CarouselTemplate;
use App\Support\Carousel\CarouselTheme;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CarouselTemplate
 */
class CarouselTemplateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'layout' => $this->layout->value,
            'size' => $this->size->value,
            'theme' => CarouselTheme::fromArray($this->theme ?? [])->toArray(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
