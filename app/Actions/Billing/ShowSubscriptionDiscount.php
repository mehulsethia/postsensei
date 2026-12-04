<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\Account;
use App\Models\Subscription;
use App\Services\Billing\DodoClient;
use App\Support\Billing\DodoAmount;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Number;

class ShowSubscriptionDiscount
{
    /**
     * The discount on the valid subscription, read from Dodo, so billing can say why the
     * charge is lower than the plan price. A percentage comes in basis points (2500 is 25%),
     * a flat amount in the smallest unit of the subscription's currency.
     *
     * @return array{value: string, duration: string, ends_at: string|null}|null
     */
    public static function execute(Account $account, ?Subscription $subscription): ?array
    {
        if (blank($subscription) || ! $account->hasDodoCustomer()) {
            return null;
        }

        $remote = app(DodoClient::class)->subscription($subscription->dodo_subscription_id);
        $discount = collect((array) data_get($remote, 'discounts', []))->first();

        if (blank($discount)) {
            return null;
        }

        return [
            'value' => self::value($discount, (string) data_get($remote, 'currency', 'USD')),
            'duration' => self::duration($discount),
            'ends_at' => data_get($discount, 'expires_at'),
        ];
    }

    /**
     * @param  array<string, mixed>  $discount
     */
    private static function value(array $discount, string $currency): string
    {
        $amount = (int) data_get($discount, 'amount', 0);

        if (data_get($discount, 'type') === 'percentage') {
            return (string) Number::percentage($amount / 100, maxPrecision: 2, locale: App::currentLocale());
        }

        return DodoAmount::format($amount, $currency);
    }

    /**
     * Stripe's words the page already uses: once, for a number of cycles, or forever.
     *
     * @param  array<string, mixed>  $discount
     */
    private static function duration(array $discount): string
    {
        $cycles = data_get($discount, 'subscription_cycles');

        if ($cycles === null) {
            return 'forever';
        }

        if ((int) $cycles <= 1) {
            return 'once';
        }

        return 'repeating';
    }
}
