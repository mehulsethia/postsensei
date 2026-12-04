<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Offer\RedeemOffer;
use App\Enums\Billing\Interval;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\PostHog\BillingEvent;
use App\Enums\PostHog\CheckoutEvent;
use App\Enums\PostHog\PlanEvent;
use App\Enums\PostHog\TrialEvent;
use App\Jobs\PostHog\CaptureAccountEvent;
use App\Jobs\PostHog\SyncUser;
use App\Models\Account;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\PostHogService;
use App\Support\Billing\DodoAmount;
use App\Support\Billing\DodoCheckout;
use BackedEnum;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Brings a Dodo Payments subscription into the app (DECISIONS.md 030): the local row, the
 * account's plan, the offer it redeemed, the end of a trial without a card, and the billing
 * events. Called with the subscription as Dodo's API returns it, from its webhooks and from
 * the checkout's return page, so the order they arrive in never matters.
 */
class SyncDodoSubscription
{
    /**
     * @param  array<string, mixed>  $remote  a Dodo subscription object
     */
    public static function execute(Account $account, array $remote): Subscription
    {
        [$subscription, $before] = DB::transaction(function () use ($account, $remote): array {
            $existing = Subscription::query()
                ->where('dodo_subscription_id', data_get($remote, 'subscription_id'))
                ->lockForUpdate()
                ->first();

            $before = [
                'exists' => filled($existing),
                'status' => $existing?->status,
                'product' => $existing?->dodo_product_id,
                'plan' => $account->plan,
                'on_generic_trial' => $account->onGenericTrial(),
            ];

            $subscription = $existing ?? new Subscription(['dodo_subscription_id' => data_get($remote, 'subscription_id')]);
            $subscription->account()->associate($account);
            $subscription->fill(self::attributes($remote))->save();

            self::syncAccount($account, $subscription, $remote);

            return [$subscription, $before];
        });

        rescue(fn () => self::track($account->refresh(), $subscription, $remote, $before));

        return $subscription;
    }

    /**
     * Records the account's first charge: Dodo confirms a payment of a subscription.
     */
    public static function recordPayment(Account $account): void
    {
        if (filled($account->first_paid_at)) {
            return;
        }

        Account::withoutTimestamps(fn (): bool => $account->forceFill(['first_paid_at' => now()])->saveQuietly());
    }

    /**
     * @param  array<string, mixed>  $remote
     * @return array<string, mixed>
     */
    private static function attributes(array $remote): array
    {
        $status = SubscriptionStatus::tryFrom((string) data_get($remote, 'status')) ?? SubscriptionStatus::Pending;
        $createdAt = self::date(data_get($remote, 'created_at'));
        $trialDays = (int) data_get($remote, 'trial_period_days', 0);
        $nextBilling = self::date(data_get($remote, 'next_billing_date'));
        $cancelAtPeriodEnd = (bool) data_get($remote, 'cancel_at_next_billing_date', false);

        return [
            'dodo_product_id' => (string) data_get($remote, 'product_id'),
            'status' => $status,
            'trial_ends_at' => self::trialEnd($createdAt, $trialDays),
            'next_billing_at' => $nextBilling,
            'cancel_at_next_billing_date' => $cancelAtPeriodEnd,
            'ends_at' => self::endsAt($status, $remote, $cancelAtPeriodEnd, $nextBilling),
        ];
    }

    /**
     * The plan follows the product while the subscription is active, a subscription that
     * gives access ends the trial without a card it replaces, and the claimed offer is used up.
     *
     * @param  array<string, mixed>  $remote
     */
    private static function syncAccount(Account $account, Subscription $subscription, array $remote): void
    {
        if ($subscription->status->setsPlan()) {
            $plan = Plan::forDodoProducts([$subscription->dodo_product_id])->first();

            if (blank($plan)) {
                Log::warning('Dodo subscription for a product no plan has', ['account_id' => $account->id, 'product_id' => $subscription->dodo_product_id]);
            }

            if (filled($plan)) {
                $account->forceFill(['plan_id' => $plan->id]);
            }
        }

        if ($subscription->status->clearsPlan() && self::isCurrent($account, $subscription)) {
            $account->forceFill(['plan_id' => null]);
        }

        if ($subscription->valid()) {
            $account->forceFill(['trial_ends_at' => null]);
            RedeemOffer::execute($account, data_get($remote, ['metadata', DodoCheckout::OFFER_METADATA_KEY]));
        }

        $account->save();
    }

    /** An old subscription ending never takes away the plan of a newer one. */
    private static function isCurrent(Account $account, Subscription $subscription): bool
    {
        return $account->subscriptions()
            ->whereKeyNot($subscription->getKey())
            ->get()
            ->doesntContain(fn (Subscription $other): bool => $other->valid());
    }

    /**
     * @param  array<string, mixed>  $remote
     * @param  array{exists: bool, status: SubscriptionStatus|null, product: string|null, plan: Plan|null, on_generic_trial: bool}  $before
     */
    private static function track(Account $account, Subscription $subscription, array $remote, array $before): void
    {
        if (! PostHogService::shouldTrack() || blank($account->owner_id)) {
            return;
        }

        $properties = [
            'subscription_status' => $subscription->status->value,
            'plan_name' => $account->plan?->name,
            'interval' => self::interval($account, $subscription)?->value,
            'offer' => data_get($remote, ['metadata', DodoCheckout::OFFER_SLUG_METADATA_KEY]),
        ];

        $events = self::events($account, $subscription, $remote, $before);

        foreach ($events as [$event, $extra]) {
            self::capture($account, $event, [...$properties, ...$extra]);
        }

        if (filled($events)) {
            SyncUser::dispatch((string) $account->owner_id);
        }
    }

    /**
     * What changed, as the billing events PostHog already knows. A subscription is born
     * active on a trial (trial.started) or charged at once (checkout.completed, with the
     * revenue); a subscription taken during a trial without a card converts it.
     *
     * @param  array<string, mixed>  $remote
     * @param  array{exists: bool, status: SubscriptionStatus|null, product: string|null, plan: Plan|null, on_generic_trial: bool}  $before
     * @return list<array{0: BackedEnum, 1: array<string, mixed>}>
     */
    private static function events(Account $account, Subscription $subscription, array $remote, array $before): array
    {
        $becameValid = $subscription->valid() && ($before['status']?->givesAccess() !== true);
        $events = [];

        if (! $before['exists'] && $subscription->becameBillable()) {
            $events[] = [BillingEvent::Created, []];
        }

        if ($before['exists'] && $before['status'] !== $subscription->status) {
            $events[] = [BillingEvent::Updated, ['previous_status' => $before['status']?->value]];
        }

        if ($becameValid && $subscription->onTrial() && self::claim('trial_started', $subscription)) {
            $events[] = [TrialEvent::Started, ['trial_ends_at' => $subscription->trial_ends_at?->toIso8601String()]];
        }

        if ($becameValid && ! $subscription->onTrial() && self::claim('checkout_completed', $subscription)) {
            $events[] = [CheckoutEvent::Completed, self::revenue($remote)];
        }

        if ($becameValid && $before['on_generic_trial'] && self::claim('trial_converted', $subscription)) {
            $events[] = [TrialEvent::Converted, []];
        }

        if ($before['exists'] && filled($before['product']) && $before['product'] !== $subscription->dodo_product_id) {
            $events[] = [self::planDirection($before['plan'], $account->plan), ['previous_plan' => $before['plan']?->name]];
        }

        if ($subscription->status->clearsPlan() && $before['status']?->clearsPlan() !== true && self::claim('cancelled', $subscription)) {
            $events[] = [BillingEvent::Cancelled, [
                'cancel_reason' => data_get($remote, 'cancel_reason'),
                'cancel_feedback' => data_get($remote, 'cancellation_feedback'),
            ]];
        }

        return $events;
    }

    /**
     * The first charge's value, for ad conversions, on the checkout that charged it.
     *
     * @param  array<string, mixed>  $remote
     * @return array<string, mixed>
     */
    public static function revenue(array $remote): array
    {
        $amount = data_get($remote, 'recurring_pre_tax_amount');
        $currency = data_get($remote, 'currency');

        if (! is_numeric($amount) || blank($currency)) {
            return [];
        }

        return [
            'conversion_value' => DodoAmount::value((int) $amount, (string) $currency),
            'conversion_currency' => strtoupper((string) $currency),
            'conversion_transaction_id' => data_get($remote, 'subscription_id'),
        ];
    }

    private static function planDirection(?Plan $from, ?Plan $to): PlanEvent
    {
        if (($to?->sort ?? 0) < ($from?->sort ?? 0)) {
            return PlanEvent::Downgraded;
        }

        return PlanEvent::Upgraded;
    }

    private static function interval(Account $account, Subscription $subscription): ?Interval
    {
        if (blank($account->plan)) {
            return null;
        }

        return Interval::forProduct($account->plan, $subscription->dodo_product_id);
    }

    /**
     * Webhooks repeat and the return page syncs too: each business event counts once per
     * subscription.
     */
    private static function claim(string $event, Subscription $subscription): bool
    {
        return Cache::add("billing:{$event}:{$subscription->dodo_subscription_id}", true, now()->addDays(30));
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private static function capture(Account $account, BackedEnum $event, array $properties): void
    {
        CaptureAccountEvent::dispatch((string) $account->owner_id, (string) $account->id, $event, array_filter($properties, fn (mixed $value): bool => $value !== null));
    }

    private static function trialEnd(?CarbonImmutable $createdAt, int $trialDays): ?CarbonImmutable
    {
        if (blank($createdAt) || $trialDays <= 0) {
            return null;
        }

        return $createdAt->addDays($trialDays);
    }

    /**
     * @param  array<string, mixed>  $remote
     */
    private static function endsAt(SubscriptionStatus $status, array $remote, bool $cancelAtPeriodEnd, ?CarbonImmutable $nextBilling): ?CarbonImmutable
    {
        if ($status->clearsPlan()) {
            return self::date(data_get($remote, 'cancelled_at')) ?? self::date(data_get($remote, 'expires_at')) ?? now()->toImmutable();
        }

        if ($cancelAtPeriodEnd) {
            return $nextBilling;
        }

        return null;
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if (blank($value) || ! is_string($value)) {
            return null;
        }

        return rescue(fn (): CarbonImmutable => CarbonImmutable::parse($value), null, false);
    }
}
