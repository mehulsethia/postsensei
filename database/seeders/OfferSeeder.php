<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Offer;
use Illuminate\Database\Seeder;

class OfferSeeder extends Seeder
{
    /**
     * Local offers to try the Welcome checkout with, run by hand with
     * `php artisan db:seed --class=OfferSeeder`. Their discount codes live in Dodo Payments
     * test mode; other environments add their offers by hand.
     */
    public function run(): void
    {
        Offer::updateOrCreate(
            ['slug' => 'ft7d'],
            ['starts_at' => now(), 'trial_days' => 7, 'first_subscription_only' => true],
        );

        Offer::updateOrCreate(
            ['slug' => 'ft7dnc'],
            ['starts_at' => now(), 'trial_days' => 7, 'requires_card' => false, 'first_subscription_only' => true],
        );

        Offer::updateOrCreate(
            ['slug' => 'bf26'],
            ['starts_at' => now(), 'dodo_discount_code' => 'BF26', 'show_banner' => true],
        );

        Offer::updateOrCreate(
            ['slug' => 'fm1'],
            ['starts_at' => now(), 'dodo_discount_code' => 'FM1', 'first_subscription_only' => true],
        );
    }
}
