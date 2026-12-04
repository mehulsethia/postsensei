<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Offer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Offer>
 */
class OfferFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(3),
            'dodo_discount_code' => fake()->unique()->bothify('CODE????????'),
            'starts_at' => now()->subDay(),
            'ends_at' => null,
            'max_redemptions' => null,
            'trial_days' => null,
            'allow_promotion_codes' => false,
            'requires_card' => true,
            'first_subscription_only' => false,
            'show_banner' => false,
        ];
    }

    public function upcoming(): static
    {
        return $this->state(fn (array $attributes): array => [
            'starts_at' => now()->addDay(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDay(),
        ]);
    }

    public function limitedTo(int $places): static
    {
        return $this->state(fn (array $attributes): array => [
            'max_redemptions' => $places,
        ]);
    }

    public function trial(int $days): static
    {
        return $this->state(fn (array $attributes): array => [
            'dodo_discount_code' => null,
            'trial_days' => $days,
        ]);
    }

    public function withoutCard(): static
    {
        return $this->state(fn (array $attributes): array => [
            'requires_card' => false,
        ]);
    }

    public function allowingPromotionCodes(): static
    {
        return $this->state(fn (array $attributes): array => [
            'allow_promotion_codes' => true,
        ]);
    }

    /**
     * The Black Friday 2026 offer: 50% off the first 3 months, with its banner.
     */
    public function blackFriday(): static
    {
        return $this->state(fn (array $attributes): array => [
            'slug' => 'bf26',
            'dodo_discount_code' => 'BF26',
            'show_banner' => true,
        ]);
    }

    /**
     * The $1 first month, for accounts that never subscribed.
     */
    public function firstMonth(): static
    {
        return $this->state(fn (array $attributes): array => [
            'slug' => 'fm1',
            'dodo_discount_code' => 'FM1',
            'first_subscription_only' => true,
        ]);
    }

    /**
     * The 7-day free trial.
     */
    public function freeTrial(): static
    {
        return $this->state(fn (array $attributes): array => [
            'slug' => 'ft7d',
            'dodo_discount_code' => null,
            'trial_days' => 7,
            'first_subscription_only' => true,
        ]);
    }

    public function withBanner(): static
    {
        return $this->state(fn (array $attributes): array => [
            'show_banner' => true,
        ]);
    }

    public function firstSubscriptionOnly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'first_subscription_only' => true,
        ]);
    }
}
