<?php

declare(strict_types=1);

namespace App\Support\Carousel;

use App\Enums\Carousel\Layout;
use App\Enums\Carousel\Size;
use App\Models\CarouselTemplate;

/**
 * Everything the renderer needs to draw slides: a layout, a size and a theme. Built from a
 * saved template, from a template being edited (preview) or from the defaults.
 */
final readonly class CarouselDesign
{
    public function __construct(
        public Layout $layout = Layout::DEFAULT,
        public Size $size = Size::DEFAULT,
        public CarouselTheme $theme = new CarouselTheme,
    ) {}

    public static function fromTemplate(CarouselTemplate $template): self
    {
        return new self($template->layout, $template->size, CarouselTheme::fromArray($template->theme ?? []));
    }

    /**
     * @param  array<string, mixed>  $design  validated layout, size and theme
     */
    public static function fromArray(array $design): self
    {
        return new self(
            Layout::from((string) data_get($design, 'layout', Layout::DEFAULT->value)),
            Size::from((string) data_get($design, 'size', Size::DEFAULT->value)),
            CarouselTheme::fromArray((array) data_get($design, 'theme', [])),
        );
    }
}
