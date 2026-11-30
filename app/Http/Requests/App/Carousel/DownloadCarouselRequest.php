<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Carousel;

use App\Models\CarouselTemplate;
use App\Support\Carousel\Slide;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The files of a rendered carousel to download: its PDF, or its images as one ZIP. Which files
 * the workspace owns is checked by the controller, so another workspace's ids read as missing.
 */
class DownloadCarouselRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', CarouselTemplate::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'media' => ['required', 'array', 'min:1', 'max:'.Slide::MAX_SLIDES],
            'media.*' => ['required', 'uuid', 'distinct'],
        ];
    }
}
