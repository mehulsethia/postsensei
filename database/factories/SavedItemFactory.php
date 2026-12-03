<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Saved\CaptureSource;
use App\Models\SavedItem;
use App\Models\Workspace;
use App\Support\Saved\SavedUrl;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedItem>
 */
class SavedItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $handle = fake()->userName();
        $statusId = fake()->unique()->numberBetween(1000, 9_999_999);
        $url = "https://x.com/{$handle}/status/{$statusId}";

        return [
            'workspace_id' => Workspace::factory(),
            'user_id' => null,
            'network' => SourceNetwork::X,
            'source_url' => $url,
            'url_hash' => SavedUrl::hash($url),
            'author_name' => fake()->name(),
            'author_handle' => fake()->userName(),
            'text' => fake()->paragraph(),
            'media' => [],
            'posted_at' => now()->subDays(3),
            'captured_via' => CaptureSource::Extension,
            'idea_id' => null,
        ];
    }
}
