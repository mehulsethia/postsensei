<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Carousel;

use App\Enums\Carousel\Format;
use App\Models\CarouselTemplate;
use App\Support\Carousel\Slide;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RenderCarouselRequest extends FormRequest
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
            'carousel_template_id' => [
                'nullable',
                'uuid',
                Rule::exists('carousel_templates', 'id')->where('workspace_id', $this->user()->current_workspace_id),
            ],
            'format' => ['required', Rule::enum(Format::class)],
            'slides' => ['required', 'array', 'min:'.Slide::MIN_SLIDES, 'max:'.Slide::MAX_SLIDES],
            'slides.*.heading' => ['required', 'string', 'max:'.Slide::HEADING_MAX],
            'slides.*.body' => ['nullable', 'string', 'max:'.Slide::BODY_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slides.min' => 'A carousel needs at least '.Slide::MIN_SLIDES.' slides.',
            'slides.max' => 'A carousel takes at most '.Slide::MAX_SLIDES.' slides.',
            'slides.*.heading.required' => 'Give every slide a heading.',
        ];
    }
}
