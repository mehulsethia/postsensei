<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Carousel;

use App\Enums\Carousel\Font;
use App\Enums\Carousel\Layout;
use App\Enums\Carousel\Size;
use App\Models\CarouselTemplate;
use App\Support\Carousel\CarouselTheme;
use App\Support\Carousel\Slide;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A design being edited and the slides to show with it. Nothing is stored: the response is
 * the slides' HTML for the editor's sandboxed iframe.
 */
class PreviewCarouselRequest extends FormRequest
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
            'layout' => ['required', Rule::enum(Layout::class)],
            'size' => ['required', Rule::enum(Size::class)],
            'theme' => ['required', 'array'],
            'theme.background' => ['required', 'string', 'regex:'.CarouselTheme::COLOR_PATTERN],
            'theme.text' => ['required', 'string', 'regex:'.CarouselTheme::COLOR_PATTERN],
            'theme.accent' => ['required', 'string', 'regex:'.CarouselTheme::COLOR_PATTERN],
            'theme.font' => ['required', Rule::enum(Font::class)],
            'theme.author_name' => ['nullable', 'string', 'max:80'],
            'theme.author_handle' => ['nullable', 'string', 'max:80'],
            'theme.show_author' => ['required', 'boolean'],
            'theme.show_page_numbers' => ['required', 'boolean'],
            'theme.show_swipe_hint' => ['required', 'boolean'],
            'slides' => ['required', 'array', 'min:1', 'max:'.Slide::MAX_SLIDES],
            'slides.*.heading' => ['nullable', 'string', 'max:'.Slide::HEADING_MAX],
            'slides.*.body' => ['nullable', 'string', 'max:'.Slide::BODY_MAX],
        ];
    }
}
