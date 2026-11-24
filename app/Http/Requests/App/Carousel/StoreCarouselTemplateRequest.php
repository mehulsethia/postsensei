<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Carousel;

use App\Enums\Carousel\Font;
use App\Enums\Carousel\Layout;
use App\Enums\Carousel\Size;
use App\Models\CarouselTemplate;
use App\Support\Carousel\CarouselTheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCarouselTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', CarouselTemplate::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['theme.*.regex' => 'Pick a color as #RRGGBB.'];
    }
}
