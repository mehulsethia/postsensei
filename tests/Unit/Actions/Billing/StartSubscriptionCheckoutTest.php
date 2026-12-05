<?php

declare(strict_types=1);

use App\Actions\Billing\StartSubscriptionCheckout;
use App\Enums\Billing\CheckoutOrigin;
use App\Enums\Billing\Interval;
use App\Enums\Plan\Slug;
use App\Enums\PostHog\CheckoutEvent;
use App\Jobs\PostHog\CaptureAccountEvent;
use App\Models\Account;
use App\Models\Offer;
use App\Models\Plan;
use App\Models\User;
use App\Support\Billing\DodoCheckout;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function () {
    config(['services.dodo.api_key' => 'dodo_test_fake']);

    $this->plan = Plan::where('slug', Slug::Socials)->firstOrFail();
    $this->plan->update(['dodo_monthly_product_id' => 'pdt_month', 'dodo_yearly_product_id' => 'pdt_year']);

    $this->owner = User::factory()->create(['utm_source' => 'newsletter', 'fbclid' => 'fb-123', 'referral_source' => null]);
    $this->account = $this->owner->account;

    $api = config('trypost.dodo.api');

    Http::fake([
        "{$api}/customers" => Http::response(['customer_id' => 'cus_new', 'email' => $this->owner->email, 'name' => $this->owner->name]),
        "{$api}/checkouts" => Http::response(['session_id' => 'cks_1', 'checkout_url' => 'https://checkout.dodopayments.test/cks_1']),
    ]);
});

function startCheckout(Account $account, Plan $plan, Interval $interval = Interval::Monthly, ?Offer $offer = null, CheckoutOrigin $origin = CheckoutOrigin::Welcome): Response
{
    return app(StartSubscriptionCheckout::class)->redirect($account->fresh(), $plan, $interval, route('app.welcome.plan'), $offer, $origin);
}

/**
 * @return array<string, mixed>
 */
function sentCheckout(): array
{
    $request = collect(Http::recorded())->map(fn (array $pair): Request => $pair[0])->first(fn (Request $request): bool => str_ends_with($request->url(), '/checkouts'));

    expect($request)->not->toBeNull();

    return $request->data();
}

test('opens the Dodo checkout for the plan product and sends the owner there', function () {
    $response = startCheckout($this->account, $this->plan);

    expect($response->headers->get('X-Inertia-Location') ?? $response->headers->get('Location'))->toBe('https://checkout.dodopayments.test/cks_1')
        ->and(sentCheckout())->toMatchArray([
            'product_cart' => [['product_id' => 'pdt_month', 'quantity' => 1]],
            'customer' => ['customer_id' => 'cus_new'],
            'return_url' => route('app.billing.processing', ['from' => 'welcome']),
            'cancel_url' => route('app.welcome.plan'),
        ]);
});

test('creates the Dodo customer once with the owner name, email and attribution, and keeps it', function () {
    startCheckout($this->account, $this->plan);
    startCheckout($this->account, $this->plan);

    $customers = collect(Http::recorded())->map(fn (array $pair): Request => $pair[0])->filter(fn (Request $request): bool => str_ends_with($request->url(), '/customers'));

    expect($customers)->toHaveCount(1)
        ->and($customers->first()->data())->toMatchArray(['name' => $this->owner->name, 'email' => $this->owner->email])
        ->and((array) $customers->first()->data()['metadata'])->toBe(['utm_source' => 'newsletter', 'fbclid' => 'fb-123', 'account_id' => $this->account->id])
        ->and($this->account->fresh()->dodo_customer_id)->toBe('cus_new');
});

test('an owner who left every attribution field empty sends only the account id', function () {
    $owner = User::factory()->create(['referral_source' => null]);

    startCheckout($owner->account, $this->plan);

    $customer = collect(Http::recorded())->map(fn (array $pair): Request => $pair[0])->first(fn (Request $request): bool => str_ends_with($request->url(), '/customers'));

    expect((array) $customer->data()['metadata'])->toBe(['account_id' => $owner->account->id]);
});

test('an oversized click id is cut to 500 characters in the customer metadata', function () {
    $this->owner->forceFill(['fbclid' => str_repeat('a', 900)])->save();

    expect($this->owner->fresh()->billingMetadata()['fbclid'])->toBe(str_repeat('a', 500));
});

test('the checkout carries the account, plan, interval and offer in its metadata', function () {
    $offer = Offer::factory()->create();

    startCheckout($this->account, $this->plan, Interval::Monthly, $offer);

    expect(sentCheckout()['metadata'])->toBe([
        DodoCheckout::ACCOUNT_METADATA_KEY => $this->account->id,
        DodoCheckout::PLAN_METADATA_KEY => 'socials',
        DodoCheckout::INTERVAL_METADATA_KEY => 'monthly',
        DodoCheckout::OFFER_METADATA_KEY => $offer->id,
        DodoCheckout::OFFER_SLUG_METADATA_KEY => $offer->slug,
    ]);
});

test('a yearly checkout uses the yearly product and gets no offer', function () {
    $offer = Offer::factory()->create();

    startCheckout($this->account, $this->plan, Interval::Yearly, $offer);

    expect(sentCheckout())->toMatchArray(['product_cart' => [['product_id' => 'pdt_year', 'quantity' => 1]]])
        ->and(sentCheckout())->not->toHaveKey('discount_codes')
        ->and(sentCheckout()['metadata'])->not->toHaveKey(DodoCheckout::OFFER_METADATA_KEY);
});

test('a plan other than Socials gets no offer', function () {
    $workspaces = Plan::where('slug', Slug::Workspaces)->firstOrFail();
    $workspaces->update(['dodo_monthly_product_id' => 'pdt_ws_month']);

    startCheckout($this->account, $workspaces, Interval::Monthly, Offer::factory()->create());

    expect(sentCheckout())->not->toHaveKey('discount_codes');
});

test('a discount offer sends its code and turns the code field off', function () {
    startCheckout($this->account, $this->plan, Interval::Monthly, Offer::factory()->firstMonth()->create());

    expect(sentCheckout())->toMatchArray([
        'discount_codes' => ['FM1'],
        'feature_flags' => ['allow_discount_code' => false, 'allow_currency_selection' => false],
    ]);
});

test('without an offer the full price is charged and a code may be typed', function () {
    startCheckout($this->account, $this->plan);

    expect(sentCheckout())->toMatchArray(['feature_flags' => ['allow_discount_code' => true, 'allow_currency_selection' => false]])
        ->and(sentCheckout())->not->toHaveKeys(['discount_codes', 'subscription_data']);
});

test('a trial offer sends its trial days, and the code field only when the offer allows it', function (bool $allowsCodes) {
    $offer = Offer::factory()->freeTrial()->state(['allow_promotion_codes' => $allowsCodes])->create();

    startCheckout($this->account, $this->plan, Interval::Monthly, $offer);

    expect(sentCheckout())->toMatchArray([
        'subscription_data' => ['trial_period_days' => 7],
        'feature_flags' => ['allow_discount_code' => $allowsCodes, 'allow_currency_selection' => false],
    ]);
})->with(['codes allowed' => true, 'codes not allowed' => false]);

test('a leftover plan is cleared before the checkout opens', function () {
    $this->account->update(['plan_id' => $this->plan->id]);

    startCheckout($this->account, $this->plan);

    expect($this->account->fresh()->plan_id)->toBeNull();
});

test('an account on a trial without a card keeps its plan while it subscribes', function () {
    $this->account->forceFill(['plan_id' => $this->plan->id, 'trial_ends_at' => now()->addDays(3)])->save();

    startCheckout($this->account, $this->plan, origin: CheckoutOrigin::Billing);

    expect($this->account->fresh()->plan_id)->toBe($this->plan->id)
        ->and(sentCheckout()['return_url'])->toBe(route('app.billing.processing', ['from' => 'billing']));
});

test('checkout.started is tracked on the owner with the plan, interval and offer', function () {
    enablePostHog();
    Queue::fake([CaptureAccountEvent::class]);
    $offer = Offer::factory()->firstMonth()->create();

    startCheckout($this->account, $this->plan, Interval::Monthly, $offer);

    Queue::assertPushed(CaptureAccountEvent::class, fn (CaptureAccountEvent $job): bool => $job->event === CheckoutEvent::Started
        && $job->distinctId === $this->owner->id
        && $job->properties === ['plan_name' => 'Socials', 'interval' => 'monthly', 'offer' => 'fm1']);
});

test('checkout always bills in USD, the currency of the pricing page, without a currency picker', function () {
    startCheckout($this->account, $this->plan);

    expect(sentCheckout())->toMatchArray(['billing_currency' => 'USD'])
        ->and(sentCheckout()['feature_flags']['allow_currency_selection'])->toBeFalse();
});
