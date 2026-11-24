<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Carousel\Layout;
use App\Enums\Carousel\Size;
use App\Models\CarouselTemplate;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Carousel\CarouselTheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CarouselTemplate>
 */
class CarouselTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'user_id' => User::factory(),
            'name' => fake()->words(2, true),
            'layout' => Layout::Bold,
            'size' => Size::Portrait,
            'theme' => (new CarouselTheme(authorName: fake()->name(), authorHandle: '@'.fake()->userName()))->toArray(),
        ];
    }
}
