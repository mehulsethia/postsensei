<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Carousel;

use App\Models\CarouselTemplate;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A link to one post of an X or Threads thread, to import into Create > Carousels. Which
 * links are accepted is decided by ThreadUrl, so the message names the networks.
 */
class ImportCarouselThreadRequest extends FormRequest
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
            'url' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.required' => 'Paste a link to a post on X or Threads.',
        ];
    }
}
