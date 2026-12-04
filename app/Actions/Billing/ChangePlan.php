<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\CheckoutOrigin;
use App\Enums\Billing\Interval;
use App\Exceptions\Billing\DodoException;
use App\Models\Account;
use App\Models\Plan;
use App\Services\Billing\DodoClient;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ChangePlan
{
    public function __construct(private DodoClient $dodo, private StartSubscriptionCheckout $checkout) {}

    /**
     * Moves the account to a plan's product, once `swapPlan` allows it. A subscription changes
     * plan at Dodo, charged the prorated difference at once and refused when that charge
     * fails; a trial without a card subscribes through checkout instead, with a discount
     * offer the owner claimed meanwhile. A change to a yearly product drops the discount: an
     * offer is written for Socials monthly, and would otherwise come off a whole year.
     */
    public function execute(Account $account, Plan $plan, Interval $interval): Response
    {
        $authorization = Gate::inspect('swapPlan', [$account, $plan]);

        if ($authorization->denied()) {
            return back()->with('flash.error', $authorization->message());
        }

        $productId = $interval->productIdFor($plan);

        abort_if(blank($productId), Response::HTTP_UNPROCESSABLE_ENTITY, 'No product configured for this interval');

        $subscription = $account->validSubscription();

        if (blank($subscription)) {
            return $this->checkout->redirect(
                $account,
                $plan,
                $interval,
                route('app.billing.index'),
                $account->currentOffer(withTrial: false),
                CheckoutOrigin::Billing,
            );
        }

        if ($subscription->dodo_product_id !== $productId) {
            try {
                $this->dodo->changePlan($subscription->dodo_subscription_id, $this->change($productId, $interval));
            } catch (DodoException $exception) {
                report($exception);

                return redirect()->route('app.billing.index')->with('flash.error', __('billing.flash.plan_change_failed'));
            }

            $subscription = SyncDodoSubscription::execute($account, $this->dodo->subscription($subscription->dodo_subscription_id));
        }

        if (! $subscription->status->setsPlan()) {
            return redirect()->route('app.billing.index');
        }

        $account->update(['plan_id' => $plan->id]);

        return redirect()->route('app.billing.index')
            ->with('flash.success', __('billing.flash.plan_changed', ['plan' => $plan->name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function change(string $productId, Interval $interval): array
    {
        $change = [
            'product_id' => $productId,
            'quantity' => 1,
            'proration_billing_mode' => 'prorated_immediately',
            'on_payment_failure' => 'prevent_change',
        ];

        if ($interval === Interval::Yearly) {
            $change['discount_codes'] = [];
        }

        return $change;
    }
}
