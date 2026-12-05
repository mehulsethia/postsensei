<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Models\Offer;

/**
 * What a Dodo checkout session gets from the offer (DECISIONS.md 030, offers in AGENTS.md):
 * the discount code, the trial and the discount code field. Every session bills in
 * `trypost.dodo.currency` (USD) without a currency picker: Dodo would otherwise price an
 * Indian visitor in INR, where a subscription needs an RBI mandate (UPI or RuPay) and an
 * ordinary card is refused. Without an offer the account
 * pays the full price and may type a code. An offer's code wins over the field, as its
 * coupon did with Stripe, so a code from support cannot stack on an offer.
 */
final class DodoCheckout
{
    public const string ACCOUNT_METADATA_KEY = 'postsensei_account_id';

    public const string PLAN_METADATA_KEY = 'postsensei_plan_slug';

    public const string INTERVAL_METADATA_KEY = 'postsensei_interval';

    public const string OFFER_METADATA_KEY = 'postsensei_offer_id';

    public const string OFFER_SLUG_METADATA_KEY = 'postsensei_offer_slug';

    /**
     * The offer's and the currency's part of a `POST /checkouts` body.
     *
     * @return array<string, mixed>
     */
    public static function offerFields(?Offer $offer): array
    {
        $fields = [
            'billing_currency' => (string) config('trypost.dodo.currency'),
            'feature_flags' => [
                'allow_discount_code' => self::allowsDiscountCodeField($offer),
                'allow_currency_selection' => false,
            ],
        ];

        if (filled($offer?->dodo_discount_code)) {
            $fields['discount_codes'] = [$offer->dodo_discount_code];
        }

        if ($offer?->hasTrial()) {
            $fields['subscription_data'] = ['trial_period_days' => $offer->trial_days];
        }

        return $fields;
    }

    private static function allowsDiscountCodeField(?Offer $offer): bool
    {
        if (blank($offer)) {
            return true;
        }

        if (filled($offer->dodo_discount_code)) {
            return false;
        }

        return $offer->allow_promotion_codes;
    }
}
