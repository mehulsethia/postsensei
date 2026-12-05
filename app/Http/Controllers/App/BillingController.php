<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Billing\ChangePlan;
use App\Actions\Billing\ListAccountCards;
use App\Actions\Billing\ListAccountInvoices;
use App\Actions\Billing\ShowSubscriptionDiscount;
use App\Actions\Billing\SyncDodoSubscription;
use App\Enums\Billing\CheckoutOrigin;
use App\Enums\Billing\Interval;
use App\Enums\Billing\SubscriptionStatus;
use App\Exceptions\Billing\DodoException;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\Billing\ChangePlanRequest;
use App\Http\Resources\App\PlanResource;
use App\Models\Account;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Billing\DodoClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class BillingController extends Controller
{
    /** Return statuses Dodo sends when the checkout's payment did not go through. */
    private const array FAILED_RETURN_STATUSES = ['failed', 'cancelled', 'expired', 'requires_payment_method'];

    public function subscribe(): RedirectResponse
    {
        return redirect()->route('app.welcome.plan');
    }

    /**
     * Where Dodo's checkout returns, with `subscription_id`. The subscription is read from
     * Dodo here, so the page does not wait on the webhook; it is taken only when it belongs
     * to this account's customer.
     */
    public function processing(Request $request, DodoClient $dodo): Response|RedirectResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $account = $request->user()->accountOrFail();
        $returnsToBilling = $request->query('from') === CheckoutOrigin::Billing->value;

        $returned = $this->syncReturnedSubscription($account, $request->query('subscription_id'), $dodo);

        return Inertia::render('billing/Processing', [
            'ready' => $returnsToBilling ? $account->refresh()->planMatchesSubscription() : $account->refresh()->hasAppAccess(),
            'returnsToBilling' => $returnsToBilling,
            'failed' => $this->checkoutFailed($request->query('status'), $returned),
            'retryUrl' => $returnsToBilling ? route('app.billing.index') : route('app.welcome.plan'),
        ]);
    }

    public function index(Request $request): Response|RedirectResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $account = $request->user()->account;

        abort_unless($request->user()->isAccountOwner(), SymfonyResponse::HTTP_FORBIDDEN);

        $subscription = $account->validSubscription();

        return Inertia::render('settings/account/Billing', [
            'hasSubscription' => filled($subscription),
            'onTrial' => $account->isOnTrial(),
            'trialEndsAt' => $account->activeTrialEndsAt(),
            'subscription' => $subscription?->only(['status', 'ends_at']),
            'plan' => transform($account->plan, fn (Plan $plan): array => PlanResource::make($plan)->resolve()),
            'workspaceCount' => $account->workspaces()->count(),
            'invoices' => Inertia::scroll(fn () => ListAccountInvoices::execute(
                $account,
                max(1, $request->integer(ListAccountInvoices::PAGE_NAME, 1)),
            ))->matchOn('data.id'),
            'paymentMethods' => fn (): array => rescue(fn (): array => ListAccountCards::execute($account, $subscription), []),
            'discount' => fn (): ?array => rescue(fn (): ?array => ShowSubscriptionDiscount::execute($account, $subscription), null),
        ]);
    }

    public function changePlan(ChangePlanRequest $request, ChangePlan $changePlan): SymfonyResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        return $changePlan->execute(
            $request->user()->account,
            Plan::active()->findOrFail($request->validated('plan_id')),
            Interval::from($request->validated('interval')),
        );
    }

    /**
     * Subscribe now on billing: a trial without a card subscribes to its plan's monthly
     * product.
     */
    public function checkout(Request $request, ChangePlan $changePlan): SymfonyResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $account = $request->user()->accountOrFail();
        $plan = Plan::active()->find($account->plan_id);

        if ($account->subscribed() || blank($plan)) {
            return redirect()->route('app.billing.index');
        }

        return $changePlan->execute($account, $plan, Interval::Monthly);
    }

    /**
     * Dodo's customer portal: update the card, cancel, see every payment.
     */
    public function portal(Request $request, DodoClient $dodo): SymfonyResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $account = $request->user()->account;

        abort_unless($request->user()->isAccountOwner(), SymfonyResponse::HTTP_FORBIDDEN);

        if (! $account->hasDodoCustomer()) {
            return redirect()->route('app.billing.index');
        }

        return Inertia::location($dodo->portalLink((string) $account->dodo_customer_id, route('app.billing.index')));
    }

    /**
     * A paid charge's invoice, as Dodo draws it. Only a payment of this account's customer.
     */
    public function invoice(Request $request, string $payment, DodoClient $dodo): SymfonyResponse
    {
        $account = $request->user()->account;

        abort_unless($request->user()->isAccountOwner() && $account->hasDodoCustomer(), SymfonyResponse::HTTP_FORBIDDEN);

        try {
            $remote = $dodo->payment($payment);
        } catch (DodoException) {
            abort(SymfonyResponse::HTTP_NOT_FOUND);
        }

        abort_unless(data_get($remote, 'customer.customer_id') === $account->dodo_customer_id, SymfonyResponse::HTTP_NOT_FOUND);

        return response($dodo->invoicePdf($payment), SymfonyResponse::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"postsensei-invoice-{$payment}.pdf\"",
        ]);
    }

    private function syncReturnedSubscription(Account $account, mixed $subscriptionId, DodoClient $dodo): ?Subscription
    {
        if (! is_string($subscriptionId) || blank($subscriptionId) || ! $account->hasDodoCustomer()) {
            return null;
        }

        return rescue(function () use ($account, $subscriptionId, $dodo): ?Subscription {
            $remote = $dodo->subscription($subscriptionId);

            if (data_get($remote, 'customer.customer_id') !== $account->dodo_customer_id) {
                return null;
            }

            return SyncDodoSubscription::execute($account, $remote);
        });
    }

    /**
     * Dodo sent the owner back after a payment that did not go through: its return `status`
     * says so, or the subscription it returned failed. Processing then stops waiting.
     */
    private function checkoutFailed(mixed $status, ?Subscription $returned): bool
    {
        if (in_array($status, self::FAILED_RETURN_STATUSES, true)) {
            return true;
        }

        return $returned?->status === SubscriptionStatus::Failed;
    }
}
