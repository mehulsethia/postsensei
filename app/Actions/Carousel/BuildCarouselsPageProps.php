<?php

declare(strict_types=1);

namespace App\Actions\Carousel;

use App\Enums\Carousel\Font;
use App\Enums\Carousel\Format;
use App\Enums\Carousel\Layout;
use App\Enums\Carousel\Preset;
use App\Enums\Carousel\Size;
use App\Http\Resources\App\CarouselTemplateResource;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Carousel\CarouselTheme;
use App\Support\Carousel\Slide;

/**
 * Props of Create > Carousels: the workspace's templates, the choices a template offers and the
 * slide limits. English only (DECISIONS.md 017).
 */
class BuildCarouselsPageProps
{
    /**
     * @return array<string, mixed>
     */
    public static function execute(User $user, Workspace $workspace): array
    {
        return [
            'templates' => CarouselTemplateResource::collection($workspace->carouselTemplates()->latest()->get())->resolve(),
            'defaultTheme' => (new CarouselTheme(authorName: (string) $user->name))->toArray(),
            'presets' => array_map(fn (Preset $preset): array => ['value' => $preset->value, 'label' => __("carousels.presets.{$preset->value}"), 'design' => $preset->design((string) $user->name)->toArray()], Preset::cases()),
            'options' => [
                'layouts' => array_map(fn (Layout $layout): array => ['value' => $layout->value, 'label' => __("carousels.layouts.{$layout->value}.label"), 'description' => __("carousels.layouts.{$layout->value}.description")], Layout::cases()),
                'sizes' => array_map(fn (Size $size): array => ['value' => $size->value, 'label' => __("carousels.sizes.{$size->value}")], Size::cases()),
                'fonts' => array_map(fn (Font $font): array => ['value' => $font->value, 'label' => __("carousels.fonts.{$font->value}")], Font::cases()),
                'formats' => array_map(fn (Format $format): array => ['value' => $format->value, 'label' => __("carousels.formats.{$format->value}")], Format::cases()),
            ],
            'limits' => [
                'minSlides' => Slide::MIN_SLIDES,
                'maxSlides' => Slide::MAX_SLIDES,
                'headingMax' => Slide::HEADING_MAX,
                'bodyMax' => Slide::BODY_MAX,
            ],
        ];
    }
}
