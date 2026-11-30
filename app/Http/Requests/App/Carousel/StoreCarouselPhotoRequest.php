<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Carousel;

use App\Enums\Media\Type as MediaType;
use App\Models\CarouselTemplate;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A photo for one slide, kept as a temporary upload of the workspace.
 */
class StoreCarouselPhotoRequest extends FormRequest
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
        $maxKilobytes = (int) ceil(MediaType::Image->maxSizeInBytes() / 1024);

        return [
            'photo' => ['required', 'file', 'mimetypes:'.implode(',', MediaType::Image->allowedMimeTypes()), "max:{$maxKilobytes}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Choose a photo for the slide.',
            'photo.mimetypes' => 'Use a JPG, PNG, WebP, GIF or HEIC photo.',
            'photo.max' => 'That photo is too large.',
        ];
    }
}
