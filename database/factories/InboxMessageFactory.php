<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Inbox\Intent;
use App\Enums\Inbox\Sentiment;
use App\Enums\SocialAccount\Platform;
use App\Models\InboxMessage;
use App\Models\SocialAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InboxMessage>
 */
class InboxMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'social_account_id' => SocialAccount::factory()->threads(),
            'workspace_id' => fn (array $attributes): string => SocialAccount::query()->findOrFail($attributes['social_account_id'])->workspace_id,
            'platform' => Platform::Threads,
            'remote_id' => fake()->uuid(),
            'remote_post_id' => fake()->uuid(),
            'post_excerpt' => fake()->sentence(),
            'author_name' => fake()->name(),
            'author_handle' => fake()->userName(),
            'text' => fake()->sentence(),
            'intent' => Intent::Comment,
            'sentiment' => Sentiment::Neutral,
            'received_at' => now()->subHour(),
        ];
    }
}
