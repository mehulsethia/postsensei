<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Billing\SubscriptionStatus;
use App\Models\Account;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'dodo_subscription_id' => 'sub_'.fake()->unique()->bothify('????????????????'),
            'dodo_product_id' => 'pdt_socials_monthly',
            'status' => SubscriptionStatus::Active,
            'next_billing_at' => now()->addMonth(),
        ];
    }

    public function status(SubscriptionStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function trialing(int $days = 7): static
    {
        return $this->state(['trial_ends_at' => now()->addDays($days), 'next_billing_at' => now()->addDays($days)]);
    }
}
