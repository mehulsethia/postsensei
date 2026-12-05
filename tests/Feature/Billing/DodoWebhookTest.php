<?php

declare(strict_types=1);

use App\Enums\Billing\SubscriptionStatus;
use App\Enums\Plan\Slug;
use App\Enums\PostHog\BillingEvent;
use App\Enums\PostHog\CheckoutEvent;
use App\Enums\PostHog\InvoiceEvent;
use App\Enums\PostHog\PlanEvent;
use App\Enums\PostHog\TrialEvent;
use App\Jobs\PostHog\CaptureAccountEvent;
use App\Models\Account;
use App\Models\Offer;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Billing\DodoCheckout;
use App\Support\Billing\DodoWebhookSignature;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config(['trypost.self_hosted' => false, 'services.dodo.api_key' => 'dodo_test_fake']);

    $this->socials = Plan::where('slug', Slug::Socials)->firstOrFail();
    $this->socials->update(['dodo_monthly_product_id' => 'pdt_month', 'dodo_yearly_product_id' => 'pdt_year']);
    $this->workspaces = Plan::where('slug', Slug::Workspaces)->firstOrFail();
    $this->workspaces->update(['dodo_monthly_product_id' => 'pdt_ws_month']);

    $owner = User::factory()->create();
    $this->account = $owner->account;
    $this->account->forceFill(['dodo_customer_id' => 'cus_hook', 'plan_id' => null, 'trial_ends_at' => null])->save();
});

/**
 * Dodo answers the subscription's read with this state, whatever the webhook carried.
 *
 * @param  array<string, mixed>  $overrides
 */
function dodoHas(array $overrides = []): void
{
    Http::fake([config('trypost.dodo.api').'/subscriptions/sub_hook' => Http::response(dodoSubscription('sub_hook', 'cus_hook', $overrides))]);
}

function hookFor(string $type = 'subscription.active', array $data = [], ?string $id = null): TestResponse
{
    return postDodoWebhook($type, ['payload_type' => 'Subscription', 'subscription_id' => 'sub_hook', 'customer' => ['customer_id' => 'cus_hook'], ...$data], $id);
}

test('a delivery with a wrong or stale signature is refused and changes nothing', function () {
    dodoHas();

    $this->call('POST', route('billing.dodo.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_WEBHOOK_ID' => 'msg_forged',
        'HTTP_WEBHOOK_TIMESTAMP' => (string) now()->getTimestamp(),
        'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.base64_encode('forged'),
    ], json_encode(['type' => 'subscription.active', 'data' => ['subscription_id' => 'sub_hook', 'customer' => ['customer_id' => 'cus_hook']]]))->assertUnauthorized();

    $secret = 'whsec_'.base64_encode('secret');
    config(['services.dodo.webhook_secret' => $secret]);
    $old = now()->subMinutes(10)->getTimestamp();
    $body = '{"type":"subscription.active","data":{}}';

    $this->call('POST', route('billing.dodo.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_WEBHOOK_ID' => 'msg_old',
        'HTTP_WEBHOOK_TIMESTAMP' => (string) $old,
        'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.DodoWebhookSignature::sign($secret, 'msg_old', $old, $body),
    ], $body)->assertUnauthorized();

    expect(Subscription::count())->toBe(0);
});

test('an active subscription gives app access, sets the plan and ends a trial without a card', function () {
    $this->account->forceFill(['trial_ends_at' => now()->addDays(3)])->save();
    dodoHas();

    hookFor()->assertNoContent();

    $account = $this->account->fresh();

    expect($account->plan_id)->toBe($this->socials->id)
        ->and($account->trial_ends_at)->toBeNull()
        ->and($account->subscribed())->toBeTrue()
        ->and($account->subscription()->dodo_product_id)->toBe('pdt_month');
});

test('the webhook re-reads the subscription, so a late delivery cannot bring back an older state', function () {
    dodoHas(['status' => 'cancelled', 'cancelled_at' => now()->toIso8601String()]);

    hookFor('subscription.active', ['status' => 'active'])->assertNoContent();

    expect($this->account->fresh()->subscription()->status)->toBe(SubscriptionStatus::Cancelled)
        ->and($this->account->fresh()->plan_id)->toBeNull();
});

test('a repeated delivery is answered and handled once', function () {
    dodoHas();

    hookFor(id: 'msg_same')->assertNoContent();
    hookFor(id: 'msg_same')->assertNoContent();

    Http::assertSentCount(1);
});

test('a webhook for a customer the app does not know is answered and ignored', function () {
    Http::fake();

    postDodoWebhook('subscription.active', ['subscription_id' => 'sub_x', 'customer' => ['customer_id' => 'cus_unknown']])->assertNoContent();

    Http::assertNothingSent();
});

test('a failed Dodo read answers 500, so Dodo retries the delivery', function () {
    Http::fake([config('trypost.dodo.api').'/*' => Http::response(['code' => 'INTERNAL'], 503)]);

    hookFor()->assertServerError();
});

test('a cancelled or expired subscription clears the plan, a past due one keeps it', function (string $status, bool $keepsPlan) {
    $this->account->forceFill(['plan_id' => $this->socials->id])->save();
    dodoHas(['status' => $status]);

    hookFor('subscription.updated');

    expect($this->account->fresh()->plan_id)->toBe($keepsPlan ? $this->socials->id : null)
        ->and($this->account->fresh()->hasAppAccess())->toBe($keepsPlan);
})->with([
    'cancelled' => ['cancelled', false],
    'expired' => ['expired', false],
    'failed' => ['failed', false],
    'past due' => ['past_due', true],
]);

test('an old subscription ending never takes away the plan of the new one', function () {
    Subscription::factory()->for($this->account)->create(['dodo_subscription_id' => 'sub_new', 'dodo_product_id' => 'pdt_ws_month']);
    $this->account->forceFill(['plan_id' => $this->workspaces->id])->save();
    dodoHas(['status' => 'expired']);

    hookFor('subscription.expired');

    expect($this->account->fresh()->plan_id)->toBe($this->workspaces->id);
});

test('a cancellation at the end of the period keeps access until then', function () {
    $periodEnd = now()->addDays(12)->startOfSecond();
    dodoHas(['cancel_at_next_billing_date' => true, 'next_billing_date' => $periodEnd->toIso8601String()]);

    hookFor('subscription.updated');

    $subscription = $this->account->fresh()->subscription();

    expect($subscription->onGracePeriod())->toBeTrue()
        ->and($subscription->ends_at->equalTo($periodEnd))->toBeTrue()
        ->and($this->account->fresh()->subscriptionStatus())->toBe('canceled');
});

test('a subscription on a trial records when the trial ends', function () {
    dodoHas(['trial_period_days' => 7]);

    hookFor();

    $account = $this->account->fresh();

    expect($account->isOnTrial())->toBeTrue()
        ->and($account->activeTrialEndsAt()->isSameDay(now()->addDays(7)))->toBeTrue();
});

test('the offer named in the metadata is redeemed once the subscription is active', function () {
    $offer = Offer::factory()->create();
    $this->account->offers()->attach($offer, ['claimed_at' => now()]);
    dodoHas(['metadata' => [DodoCheckout::OFFER_METADATA_KEY => $offer->id]]);

    hookFor();

    expect($this->account->offers()->first()->pivot->redeemed_at)->not->toBeNull()
        ->and($this->account->fresh()->isFirstTimeSubscriber())->toBeFalse();
});

test('a successful charge records the first payment, a free trial authorization does not', function () {
    Subscription::factory()->for($this->account)->create(['dodo_subscription_id' => 'sub_hook']);

    postDodoWebhook('payment.succeeded', ['payment_id' => 'pay_0', 'subscription_id' => 'sub_hook', 'total_amount' => 0, 'customer' => ['customer_id' => 'cus_hook']]);
    expect($this->account->fresh()->first_paid_at)->toBeNull();

    postDodoWebhook('payment.succeeded', ['payment_id' => 'pay_1', 'subscription_id' => 'sub_hook', 'total_amount' => 1900, 'customer' => ['customer_id' => 'cus_hook']]);
    expect($this->account->fresh()->hasPaidSubscription())->toBeTrue();
});

test('a new subscription charged at once tracks the checkout with its revenue', function () {
    enablePostHog();
    Queue::fake([CaptureAccountEvent::class]);
    dodoHas(['metadata' => [DodoCheckout::OFFER_SLUG_METADATA_KEY => 'fm1']]);

    hookFor();
    hookFor('subscription.updated');

    Queue::assertPushed(CaptureAccountEvent::class, 1 + 1);
    Queue::assertPushed(CaptureAccountEvent::class, fn (CaptureAccountEvent $job): bool => $job->event === CheckoutEvent::Completed
        && $job->properties['conversion_value'] === 19.0
        && $job->properties['conversion_currency'] === 'USD'
        && $job->properties['offer'] === 'fm1'
        && $job->properties['plan_name'] === 'Socials');
    Queue::assertPushed(CaptureAccountEvent::class, fn (CaptureAccountEvent $job): bool => $job->event === BillingEvent::Created);
});

test('a new subscription on a trial tracks the trial, not a checkout', function () {
    enablePostHog();
    Queue::fake([CaptureAccountEvent::class]);
    dodoHas(['trial_period_days' => 7]);

    hookFor();

    Queue::assertPushed(CaptureAccountEvent::class, fn (CaptureAccountEvent $job): bool => $job->event === TrialEvent::Started);
    Queue::assertNotPushed(CaptureAccountEvent::class, fn (CaptureAccountEvent $job): bool => $job->event === CheckoutEvent::Completed);
});

test('subscribing during a trial without a card converts it', function () {
    enablePostHog();
    Queue::fake([CaptureAccountEvent::class]);
    $this->account->forceFill(['trial_ends_at' => now()->addDays(2)])->save();
    dodoHas();

    hookFor();

    Queue::assertPushed(CaptureAccountEvent::class, fn (CaptureAccountEvent $job): bool => $job->event === TrialEvent::Converted);
});

test('a product change tracks the upgrade, a cancellation tracks once, a failed payment tracks', function () {
    enablePostHog();
    Queue::fake([CaptureAccountEvent::class]);
    Subscription::factory()->for($this->account)->create(['dodo_subscription_id' => 'sub_hook', 'dodo_product_id' => 'pdt_month']);
    $this->account->forceFill(['plan_id' => $this->socials->id])->save();

    Http::fake([config('trypost.dodo.api').'/subscriptions/sub_hook' => Http::sequence()
        ->push(dodoSubscription('sub_hook', 'cus_hook', ['product_id' => 'pdt_ws_month']))
        ->whenEmpty(Http::response(dodoSubscription('sub_hook', 'cus_hook', ['product_id' => 'pdt_ws_month', 'status' => 'cancelled', 'cancel_reason' => 'cancelled_by_customer'])))]);

    hookFor('subscription.plan_changed');
    Queue::assertPushed(CaptureAccountEvent::class, fn (CaptureAccountEvent $job): bool => $job->event === PlanEvent::Upgraded);

    hookFor('subscription.cancelled');
    hookFor('subscription.cancelled');
    expect(Queue::pushed(CaptureAccountEvent::class, fn (CaptureAccountEvent $job): bool => $job->event === BillingEvent::Cancelled))->toHaveCount(1);

    postDodoWebhook('payment.failed', ['payment_id' => 'pay_f', 'subscription_id' => 'sub_hook', 'customer' => ['customer_id' => 'cus_hook']]);
    Queue::assertPushed(CaptureAccountEvent::class, fn (CaptureAccountEvent $job): bool => $job->event === InvoiceEvent::PaymentFailed);
});

test('the checkout return page syncs the subscription at once, only for its own customer', function () {
    $owner = $this->account->owner;
    dodoHas();

    $this->actingAs($owner)
        ->get(route('app.billing.processing', ['from' => 'welcome', 'subscription_id' => 'sub_hook']))
        ->assertInertia(fn ($page) => $page->where('ready', true));

    $other = User::factory()->create();
    $other->account->forceFill(['dodo_customer_id' => 'cus_other'])->save();

    $this->actingAs($other)
        ->get(route('app.billing.processing', ['from' => 'welcome', 'subscription_id' => 'sub_hook']))
        ->assertInertia(fn ($page) => $page->where('ready', false));

    expect(Subscription::where('account_id', $other->account_id)->exists())->toBeFalse();
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/subscriptions/sub_hook'));
});

test('the signature check accepts any of several signatures, as during a secret rotation', function () {
    $secret = 'whsec_'.base64_encode('rotated');
    $timestamp = now()->getTimestamp();
    $request = Illuminate\Http\Request::create('/', 'POST', [], [], [], [
        'HTTP_WEBHOOK_ID' => 'msg_1',
        'HTTP_WEBHOOK_TIMESTAMP' => (string) $timestamp,
        'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.base64_encode('old').' v1,'.DodoWebhookSignature::sign($secret, 'msg_1', $timestamp, '{}'),
    ], '{}');

    expect(DodoWebhookSignature::verify($request, $secret))->toBeTrue()
        ->and(DodoWebhookSignature::verify($request, ''))->toBeFalse();
});

test('Account has no Dodo customer until a checkout creates one', function () {
    expect(Account::factory()->create()->hasDodoCustomer())->toBeFalse();
});

test('a checkout Dodo returns as failed shows the failure and the way back, instead of waiting', function () {
    $owner = $this->account->owner;
    dodoHas(['status' => 'failed']);

    $this->actingAs($owner)
        ->get(route('app.billing.processing', ['from' => 'welcome', 'subscription_id' => 'sub_hook', 'status' => 'failed']))
        ->assertInertia(fn ($page) => $page
            ->where('ready', false)
            ->where('failed', true)
            ->where('retryUrl', route('app.welcome.plan'))
        );

    $this->actingAs($owner)
        ->get(route('app.billing.processing', ['from' => 'billing', 'status' => 'failed']))
        ->assertInertia(fn ($page) => $page->where('failed', true)->where('retryUrl', route('app.billing.index')));

    $this->actingAs($owner)
        ->get(route('app.billing.processing', ['from' => 'welcome']))
        ->assertInertia(fn ($page) => $page->where('failed', false));
});
