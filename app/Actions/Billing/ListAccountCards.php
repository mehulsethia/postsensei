<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\Account;
use App\Models\Subscription;
use App\Services\Billing\DodoClient;
use Illuminate\Support\Str;

class ListAccountCards
{
    /**
     * The customer's saved cards at Dodo, the subscription's card first. Nothing without a
     * valid subscription or a Dodo customer.
     *
     * @return list<array{id: string, brand: string, last4: string, exp_month: int, exp_year: int, is_default: bool}>
     */
    public static function execute(Account $account, ?Subscription $subscription): array
    {
        if (blank($subscription) || ! $account->hasDodoCustomer()) {
            return [];
        }

        $dodo = app(DodoClient::class);
        $cards = collect($dodo->paymentMethods((string) $account->dodo_customer_id))
            ->filter(fn (array $method): bool => data_get($method, 'payment_method') === 'card' && filled(data_get($method, 'card')));

        if ($cards->isEmpty()) {
            return [];
        }

        $defaultId = data_get($dodo->subscription($subscription->dodo_subscription_id), 'payment_method_id');

        if (! $cards->contains(fn (array $card): bool => data_get($card, 'payment_method_id') === $defaultId)) {
            $defaultId = data_get($cards->first(), 'payment_method_id');
        }

        return $cards
            ->sortByDesc(fn (array $card): bool => data_get($card, 'payment_method_id') === $defaultId)
            ->map(fn (array $card): array => [
                'id' => (string) data_get($card, 'payment_method_id'),
                'brand' => self::brand((string) data_get($card, 'card.card_network')),
                'last4' => (string) data_get($card, 'card.last4_digits'),
                'exp_month' => (int) data_get($card, 'card.expiry_month'),
                'exp_year' => (int) data_get($card, 'card.expiry_year'),
                'is_default' => data_get($card, 'payment_method_id') === $defaultId,
            ])
            ->values()
            ->all();
    }

    /**
     * Dodo's card network as the billing page names brands (`resources/js/lib/cardBrands.ts`):
     * lowercase, without spaces or punctuation, `American Express` as `amex`.
     */
    public static function brand(string $network): string
    {
        $brand = Str::of($network)->lower()->replaceMatches('/[^a-z]/', '')->value();

        return match ($brand) {
            'americanexpress' => 'amex',
            'dinersclub' => 'diners',
            'master' => 'mastercard',
            default => $brand,
        };
    }
}
