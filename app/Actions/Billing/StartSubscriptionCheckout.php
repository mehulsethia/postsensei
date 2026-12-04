<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\CheckoutOrigin;
use App\Enums\Billing\Interval;
use App\Enums\Plan\Slug;
use App\Enums\PostHog\CheckoutEvent;
use App\Jobs\PostHog\CaptureAccountEvent;
use App\Models\Account;
use App\Models\Offer;
use App\Models\Plan;
use App\Services\Billing\DodoClient;
use App\Services\PostHogService;
use App\Support\Billing\DodoCheckout;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the owner to a Dodo Payments hosted checkout for a plan's product. Dodo returns
 * them to Processing with the subscription's id, and its webhooks confirm it
 * (`SyncDodoSubscription`). The offer applies on Socials monthly only.
 */
class StartSubscriptionCheckout
{
    public function __construct(private DodoClient $dodo, private EnsureDodoCustomer $customer) {}

    public function redirect(Account $account, Plan $plan, Interval $interval, string $cancelUrl, ?Offer $offer = null, CheckoutOrigin $origin = CheckoutOrigin::Welcome): Response
    {
        // A leftover plan (a subscription that ended without its webhook) would let
        // Processing treat the account as paid and skip the wait.
        if (filled($account->plan_id) && ! $account->onGenericTrial()) {
            $account->update(['plan_id' => null]);
        }

        $productId = (string) $interval->productIdFor($plan);
        $offer = $this->qualifiesForOffer($plan, $interval) ? $offer : null;

        $session = $this->dodo->createCheckout([
            'product_cart' => [['product_id' => $productId, 'quantity' => 1]],
            'customer' => ['customer_id' => $this->customer->execute($account)],
            'return_url' => route('app.billing.processing', ['from' => $origin->value]),
            'cancel_url' => $cancelUrl,
            'metadata' => array_filter([
                DodoCheckout::ACCOUNT_METADATA_KEY => (string) $account->id,
                DodoCheckout::PLAN_METADATA_KEY => $plan->slug->value,
                DodoCheckout::INTERVAL_METADATA_KEY => $interval->value,
                DodoCheckout::OFFER_METADATA_KEY => $offer?->id,
                DodoCheckout::OFFER_SLUG_METADATA_KEY => $offer?->slug,
            ], filled(...)),
            ...DodoCheckout::offerFields($offer),
        ]);

        rescue(function () use ($account, $plan, $interval, $offer): void {
            CaptureAccountEvent::dispatchIf(
                PostHogService::isEnabled() && filled($account->owner_id),
                (string) $account->owner_id,
                (string) $account->id,
                CheckoutEvent::Started,
                [
                    'plan_name' => $plan->name,
                    'interval' => $interval->value,
                    'offer' => $offer?->slug,
                ],
            );
        });

        return Inertia::location((string) data_get($session, 'checkout_url'));
    }

    /**
     * Offers are written for Socials monthly, so no other product gets one.
     */
    private function qualifiesForOffer(Plan $plan, Interval $interval): bool
    {
        return $plan->slug === Slug::Socials && $interval === Interval::Monthly;
    }
}
