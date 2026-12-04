<?php

declare(strict_types=1);

use App\Actions\Billing\ListAccountInvoices;
use App\Actions\Billing\StartSubscriptionCheckout;
use App\Enums\Billing\CheckoutOrigin;
use App\Enums\Billing\Interval;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\Plan\Slug;
use App\Models\Account;
use App\Models\Offer;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

beforeEach(function () {

    $this->account = Account::factory()->create();
    $this->user = User::factory()->create([
        'account_id' => $this->account->id,
    ]);
    $this->account->update(['owner_id' => $this->user->id]);
    $this->workspace = Workspace::factory()->create([
        'account_id' => $this->account->id,
        'user_id' => $this->user->id,
    ]);
    $this->workspace->members()->attach($this->user->id, membershipPivot('member'));
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
});

// Subscribe tests
test('subscribe requires authentication', function () {
    $response = $this->get(route('app.subscribe'));

    $response->assertRedirect(route('login'));
});

test('subscribe redirects to welcome', function () {
    config(['trypost.self_hosted' => false]);

    $response = $this->actingAs($this->user)->get(route('app.subscribe'));

    $response->assertRedirect(route('app.welcome.plan'));
});

test('changePlan redirects to calendar in self hosted mode', function () {
    config(['trypost.self_hosted' => true]);

    $response = $this->actingAs($this->user)
        ->post(route('app.billing.change-plan'), [
            'plan_id' => Plan::where('slug', 'socials')->value('id'),
            'interval' => 'yearly',
        ]);

    $response->assertRedirect(route('app.calendar'));
});

test('portal redirects to calendar in self hosted mode', function () {
    config(['trypost.self_hosted' => true]);

    $response = $this->actingAs($this->user)->get(route('app.billing.portal'));

    $response->assertRedirect(route('app.calendar'));
});

// Index tests
test('billing index requires authentication', function () {
    $response = $this->get(route('app.billing.index'));

    $response->assertRedirect(route('login'));
});

test('billing index shows billing dashboard', function () {
    config(['trypost.self_hosted' => false]);

    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_test_'.fake()->uuid(),
        'status' => SubscriptionStatus::Active,
        'dodo_product_id' => 'pdt_123',
    ]);

    $response = $this->actingAs($this->user)->get(route('app.billing.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('settings/account/Billing', false)
        ->has('hasSubscription')
        ->has('plan')
        ->has('workspaceCount')
    );
});

test('billing index exposes onTrial=true and trialEndsAt for subscription-trial account', function () {
    config(['trypost.self_hosted' => false]);

    $subscriptionEndsAt = now()->addDays(5)->startOfSecond();
    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_test_'.fake()->uuid(),
        'status' => SubscriptionStatus::Active,
        'dodo_product_id' => 'pdt_123',
        'trial_ends_at' => $subscriptionEndsAt,
    ]);

    $response = $this->actingAs($this->user->fresh())->get(route('app.billing.index'));

    $response->assertInertia(fn ($page) => $page
        ->where('hasSubscription', true)
        ->where('onTrial', true)
        ->where('trialEndsAt', $subscriptionEndsAt->toIso8601ZuluString('microsecond'))
    );
});

test('billing index exposes onTrial=false and trialEndsAt=null for paying subscribed user', function () {
    config(['trypost.self_hosted' => false]);

    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_test_'.fake()->uuid(),
        'status' => SubscriptionStatus::Active,
        'dodo_product_id' => 'pdt_123',
    ]);

    $response = $this->actingAs($this->user->fresh())->get(route('app.billing.index'));

    $response->assertInertia(fn ($page) => $page
        ->where('hasSubscription', true)
        ->where('onTrial', false)
        ->where('trialEndsAt', null)
    );
});

test('billing index redirects to calendar in self hosted mode', function () {
    config(['trypost.self_hosted' => true]);

    $response = $this->actingAs($this->user)->get(route('app.billing.index'));

    $response->assertRedirect(route('app.calendar'));
});

// Processing tests
test('billing processing requires authentication', function () {
    $response = $this->get(route('app.billing.processing'));

    $response->assertRedirect(route('login'));
});

test('billing processing shows processing page', function () {
    config(['trypost.self_hosted' => false]);

    $response = $this->actingAs($this->user)->get(route('app.billing.processing'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('billing/Processing', false)
        ->has('ready')
        ->missing('redirectToOnboarding')
    );
});

test('billing processing keeps auth.plan null until the webhook writes plan_id', function () {
    config(['trypost.self_hosted' => false]);

    $this->account->update(['plan_id' => null]);
    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_test_'.fake()->uuid(),
        'status' => SubscriptionStatus::Active,
        'dodo_product_id' => 'pdt_123',
    ]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.processing'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('billing/Processing', false)
            ->where('ready', true)
            ->where('auth.plan', null)
        );
});

test('shared auth.plan exposes name slug and interval via AuthPlanResource', function () {
    config(['trypost.self_hosted' => false]);

    $plan = Plan::where('slug', 'workspace')->firstOrFail();
    $this->account->update(['plan_id' => $plan->id]);

    $response = $this->actingAs($this->user->fresh())->get(route('app.billing.processing'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('auth.plan.name', 'Workspace')
        ->where('auth.plan.slug', 'workspace')
        ->where('auth.plan.interval', 'monthly')
    );
});

test('billing processing redirects to calendar in self hosted mode', function () {
    config(['trypost.self_hosted' => true]);

    $response = $this->actingAs($this->user)->get(route('app.billing.processing'));

    $response->assertRedirect(route('app.calendar'));
});

// Checkout tests
// Portal tests
test('portal requires authentication', function () {
    $response = $this->get(route('app.billing.portal'));

    $response->assertRedirect(route('login'));
});

// Authorization tests
test('non-owner admin cannot access billing index', function () {
    config(['trypost.self_hosted' => false]);

    $admin = User::factory()->create([
        'account_id' => $this->account->id,
    ]);
    $this->workspace->members()->attach($admin->id, membershipPivot('admin'));
    $admin->update(['current_workspace_id' => $this->workspace->id]);

    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_test_'.fake()->uuid(),
        'status' => SubscriptionStatus::Active,
        'dodo_product_id' => 'pdt_123',
    ]);

    $this->actingAs($admin)->get(route('app.billing.index'))->assertForbidden();
});

test('member cannot access billing index', function () {
    config(['trypost.self_hosted' => false]);

    $member = User::factory()->create([
        'account_id' => $this->account->id,
    ]);
    $this->workspace->members()->attach($member->id, membershipPivot('member'));
    $member->update(['current_workspace_id' => $this->workspace->id]);

    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_test_'.fake()->uuid(),
        'status' => SubscriptionStatus::Active,
        'dodo_product_id' => 'pdt_123',
    ]);

    $this->actingAs($member)->get(route('app.billing.index'))->assertForbidden();
});

test('changePlan forbids a non-owner', function () {
    config(['trypost.self_hosted' => false]);

    $member = User::factory()->create(['account_id' => $this->account->id]);
    $this->workspace->members()->attach($member->id, membershipPivot('member'));
    $member->update(['current_workspace_id' => $this->workspace->id]);

    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_test_'.fake()->uuid(),
        'status' => SubscriptionStatus::Active,
        'dodo_product_id' => 'pdt_monthly',
    ]);

    $this->actingAs($member)
        ->post(route('app.billing.change-plan'), [
            'plan_id' => Plan::where('slug', 'socials')->value('id'),
            'interval' => 'yearly',
        ])
        ->assertForbidden();
});

test('changePlan writes plan_id and flashes when already on that product', function () {
    config(['trypost.self_hosted' => false]);

    $plan = Plan::where('slug', 'socials')->first();
    $plan->update([
        'dodo_monthly_product_id' => 'pdt_monthly',
        'dodo_yearly_product_id' => 'pdt_yearly',
    ]);
    $this->account->update(['plan_id' => $plan->id]);

    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_test_'.fake()->uuid(),
        'status' => SubscriptionStatus::Active,
        'dodo_product_id' => 'pdt_yearly',
    ]);
    $this->user->unsetRelation('account');

    $this->actingAs($this->user)
        ->post(route('app.billing.change-plan'), [
            'plan_id' => $plan->id,
            'interval' => 'yearly',
        ])
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHas('flash.success', __('billing.flash.plan_changed', [
            'plan' => $plan->name,
        ]));

    expect($this->account->fresh()->plan_id)->toBe($plan->id);
});

test('changePlan requires authentication', function () {
    $response = $this->post(route('app.billing.change-plan'));

    $response->assertRedirect(route('login'));
});

test('billing index exposes the plan and no account details', function (string $slug) {
    config(['trypost.self_hosted' => false]);

    $this->account->update([
        'plan_id' => Plan::where('slug', $slug)->value('id'),
    ]);
    subscribeAccount($this->account);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/account/Billing', false)
            ->missing('account')
            ->where('plan.slug', $slug)
            ->where('workspaceCount', 1)
            ->missing('workspaceLimit')
            ->where('subscription.ends_at', null)
        );
})->with([
    'socials' => ['socials'],
    'workspaces' => ['workspaces'],
]);

test('billing index exposes the end date of a cancelled subscription', function () {
    config(['trypost.self_hosted' => false]);

    $endsAt = now()->addDays(10)->startOfSecond();
    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_test_'.fake()->uuid(),
        'status' => SubscriptionStatus::Active,
        'dodo_product_id' => 'pdt_123',
        'ends_at' => $endsAt,
        'cancel_at_next_billing_date' => true,
    ]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('hasSubscription', true)
            ->where('onTrial', false)
            ->where('subscription.status', 'active')
            ->where('subscription.ends_at', $endsAt->toIso8601ZuluString('microsecond'))
        );
});

test('billing index exposes a past due subscription', function () {
    config(['trypost.self_hosted' => false]);

    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_test_'.fake()->uuid(),
        'status' => SubscriptionStatus::PastDue,
        'dodo_product_id' => 'pdt_123',
    ]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertInertia(fn ($page) => $page
            ->where('subscription.status', 'past_due')
            ->where('subscription.ends_at', null)
        );
});

test('the account settings page no longer exists', function () {
    expect(Route::has('app.account.edit'))->toBeFalse()
        ->and(Route::has('app.account.update'))->toBeFalse();
});

test('billing index shows a percentage discount and when it ends', function () {
    config(['trypost.self_hosted' => false]);
    $endsAt = now()->addMonths(3)->startOfSecond()->toIso8601String();
    fakeDodoBilling($this->account, ['type' => 'percentage', 'amount' => 5000, 'subscription_cycles' => 3, 'expires_at' => $endsAt]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('discount.value', '50%')
            ->where('discount.duration', 'repeating')
            ->where('discount.ends_at', $endsAt)
        );
});

test('billing index shows an amount discount that never ends', function () {
    config(['trypost.self_hosted' => false]);
    fakeDodoBilling($this->account, ['type' => 'flat', 'amount' => 1800, 'subscription_cycles' => null]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('discount.value', '$18.00')
            ->where('discount.duration', 'forever')
            ->where('discount.ends_at', null)
        );
});

test('billing index shows a one-cycle discount as once', function () {
    config(['trypost.self_hosted' => false]);
    fakeDodoBilling($this->account, ['type' => 'flat', 'amount' => 1800, 'subscription_cycles' => 1]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertInertia(fn ($page) => $page->where('discount.duration', 'once'));
});

test('billing index sends no discount without one', function () {
    config(['trypost.self_hosted' => false]);
    fakeDodoBilling($this->account);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('discount', null));
});

test('billing index does not ask Dodo anything without a Dodo customer', function () {
    config(['trypost.self_hosted' => false]);
    Http::fake();
    Subscription::factory()->for($this->account)->create();

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('discount', null)->where('paymentMethods', []));

    Http::assertNothingSent();
});

test('billing index sends the card brand Dodo reports, named the way the page knows it', function (string $network, string $brand) {
    config(['trypost.self_hosted' => false]);
    fakeDodoBilling($this->account, cardNetwork: $network);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('paymentMethods', 1)
            ->where('paymentMethods.0.brand', $brand)
            ->where('paymentMethods.0.last4', '4242')
            ->where('paymentMethods.0.exp_year', 2044)
            ->where('paymentMethods.0.is_default', true)
        );
})->with([
    'Mastercard' => ['Mastercard', 'mastercard'],
    'VISA' => ['VISA', 'visa'],
    'American Express' => ['American Express', 'amex'],
    'Diners Club' => ['DinersClub', 'diners'],
]);

test('billing index lists every card, the first one as the default without a subscription card', function () {
    config(['trypost.self_hosted' => false]);
    fakeDodoBilling($this->account, cardNetwork: 'visa', secondCardNetwork: 'mastercard');

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('paymentMethods', 2)
            ->where('paymentMethods.0.id', 'pm_fake')
            ->where('paymentMethods.0.is_default', true)
            ->where('paymentMethods.1.id', 'pm_fake_second')
            ->where('paymentMethods.1.brand', 'mastercard')
            ->where('paymentMethods.1.is_default', false)
        );
});

test('billing index puts the card the subscription charges first', function () {
    config(['trypost.self_hosted' => false]);
    fakeDodoBilling($this->account, cardNetwork: 'visa', secondCardNetwork: 'mastercard', subscriptionCard: 'pm_fake_second');

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('paymentMethods.0.id', 'pm_fake_second')
            ->where('paymentMethods.0.is_default', true)
            ->where('paymentMethods.1.id', 'pm_fake')
            ->where('paymentMethods.1.is_default', false)
        );
});

test('billing index lists no cards without any', function () {
    config(['trypost.self_hosted' => false]);
    fakeDodoBilling($this->account);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('paymentMethods', []));
});

test('billing index lists the paid charges a page at a time, newest first, with an invoice link', function () {
    config(['trypost.self_hosted' => false, 'app.pagination.default' => 10]);
    fakeDodoBilling($this->account, paidInvoices: 12);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('invoices.data', 10)
            ->where('invoices.data.0.id', 'pay_fake_1')
            ->where('invoices.data.0.total', '$19.00')
            ->where('invoices.data.0.invoice_pdf', route('app.billing.invoices.show', ['payment' => 'pay_fake_1']))
            ->where('invoices.data.9.id', 'pay_fake_10')
        );

    $this->get(route('app.billing.index', [ListAccountInvoices::PAGE_NAME => 2]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('invoices.data', 2)
            ->where('invoices.data.0.id', 'pay_fake_11')
            ->where('invoices.data.1.id', 'pay_fake_12')
        );

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/payments')
        && str_contains($request->url(), 'customer_id=cus_fake')
        && str_contains($request->url(), 'status=succeeded'));
});

test('billing index lists no invoices for an account without any', function () {
    config(['trypost.self_hosted' => false]);
    fakeDodoBilling($this->account);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('invoices.data', 0));
});

test('an invoice opens as the PDF Dodo draws, for the account own payment only', function () {
    config(['trypost.self_hosted' => false, 'services.dodo.api_key' => 'dodo_test_fake']);
    subscribeAccount($this->account);
    $this->account->forceFill(['dodo_customer_id' => 'cus_mine'])->save();
    $api = config('trypost.dodo.api');
    Http::fake([
        "{$api}/payments/pay_mine" => Http::response(['payment_id' => 'pay_mine', 'customer' => ['customer_id' => 'cus_mine']]),
        "{$api}/payments/pay_theirs" => Http::response(['payment_id' => 'pay_theirs', 'customer' => ['customer_id' => 'cus_other']]),
        "{$api}/invoices/payments/pay_mine" => Http::response('%PDF-1.4 invoice', 200, ['Content-Type' => 'application/pdf']),
    ]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.invoices.show', ['payment' => 'pay_mine']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->get(route('app.billing.invoices.show', ['payment' => 'pay_theirs']))->assertNotFound();

    Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/invoices/payments/pay_theirs'));
});

test('an owner on a generic trial subscribes through the checkout on the monthly product', function () {
    config(['trypost.self_hosted' => false]);
    $socials = Plan::where('slug', Slug::Socials)->firstOrFail();
    $socials->update(['dodo_monthly_product_id' => 'pdt_socials_monthly']);
    $this->account->update(['plan_id' => $socials->id, 'trial_ends_at' => now()->addDays(5)]);

    $this->mock(StartSubscriptionCheckout::class)
        ->shouldReceive('redirect')
        ->once()
        ->withArgs(fn ($account, $plan, $interval, $cancelUrl, $offer, $origin): bool => $account->is($this->account)
            && $interval === Interval::Monthly
            && $cancelUrl === route('app.billing.index')
            && $plan->is($socials)
            && $offer === null
            && $origin === CheckoutOrigin::Billing)
        ->andReturn(redirect('https://checkout.dodopayments.test/session'));

    $this->actingAs($this->user->fresh())
        ->post(route('app.billing.checkout'))
        ->assertRedirect('https://checkout.dodopayments.test/session');
});

test('a subscribed owner is sent back to billing instead of a second checkout', function () {
    config(['trypost.self_hosted' => false]);
    subscribeAccount($this->account);

    $this->mock(StartSubscriptionCheckout::class)->shouldReceive('redirect')->never();

    $this->actingAs($this->user)
        ->post(route('app.billing.checkout'))
        ->assertRedirect(route('app.billing.index'));
});

test('a member cannot open the billing checkout', function () {
    config(['trypost.self_hosted' => false]);
    $member = User::factory()->create(['account_id' => $this->account->id]);
    $this->workspace->members()->attach($member->id, membershipPivot('member'));
    $member->update(['current_workspace_id' => $this->workspace->id]);
    $this->account->update(['plan_id' => Plan::where('slug', Slug::Socials)->value('id'), 'trial_ends_at' => now()->addDays(5)]);

    $this->actingAs($member->fresh())
        ->post(route('app.billing.checkout'))
        ->assertSessionHas('flash.error', __('billing.flash.cannot_manage'));
});

test('subscribing from a generic trial applies an offer claimed meanwhile', function () {
    config(['trypost.self_hosted' => false]);
    $socials = Plan::where('slug', Slug::Socials)->firstOrFail();
    $socials->update(['dodo_monthly_product_id' => 'pdt_socials_monthly']);
    $this->account->update(['plan_id' => $socials->id, 'trial_ends_at' => now()->addDays(5)]);
    $blackFriday = Offer::factory()->blackFriday()->create();
    $this->account->offers()->attach($blackFriday, ['claimed_at' => now()]);

    $this->mock(StartSubscriptionCheckout::class)
        ->shouldReceive('redirect')
        ->once()
        ->withArgs(fn ($account, $plan, $interval, $cancelUrl, $offer): bool => $offer?->is($blackFriday) === true)
        ->andReturn(redirect('https://checkout.dodopayments.test/session'));

    $this->actingAs($this->user->fresh())
        ->post(route('app.billing.checkout'))
        ->assertRedirect('https://checkout.dodopayments.test/session');
});

test('processing returns a billing checkout to billing', function () {
    config(['trypost.self_hosted' => false]);

    $this->actingAs($this->user)
        ->get(route('app.billing.processing', ['from' => 'billing']))
        ->assertInertia(fn ($page) => $page->where('returnsToBilling', true));

    $this->actingAs($this->user)
        ->get(route('app.billing.processing', ['from' => 'welcome']))
        ->assertInertia(fn ($page) => $page->where('returnsToBilling', false));

    $this->actingAs($this->user)
        ->get(route('app.billing.processing', ['from' => ['billing']]))
        ->assertInertia(fn ($page) => $page->where('returnsToBilling', false));
});

test('loading more invoices does not ask Dodo for the cards or the discount', function () {
    config(['trypost.self_hosted' => false, 'app.pagination.default' => 10]);
    fakeDodoBilling($this->account, paidInvoices: 12);

    $page = $this->actingAs($this->user->fresh())->get(route('app.billing.index'))->assertOk()->viewData('page');
    $before = count(Http::recorded());

    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $page['version'],
        'X-Inertia-Partial-Component' => 'settings/account/Billing',
        'X-Inertia-Partial-Data' => 'invoices',
    ])->get(route('app.billing.index'))->assertOk();

    $urls = collect(Http::recorded())->slice($before)->map(fn (array $pair): string => $pair[0]->url());

    expect($urls)->not->toBeEmpty()
        ->and($urls->contains(fn (string $url): bool => str_contains($url, 'payment-methods') || str_contains($url, '/subscriptions/')))->toBeFalse();
});

test('subscribing from a generic trial never adds another trial', function () {
    config(['trypost.self_hosted' => false]);
    $socials = Plan::where('slug', Slug::Socials)->firstOrFail();
    $socials->update(['dodo_monthly_product_id' => 'pdt_socials_monthly']);
    $this->account->update(['plan_id' => $socials->id, 'trial_ends_at' => now()->addDays(5)]);
    $this->account->offers()->attach(Offer::factory()->trial(14)->create(), ['claimed_at' => now()]);

    $this->mock(StartSubscriptionCheckout::class)
        ->shouldReceive('redirect')
        ->once()
        ->withArgs(fn ($account, $plan, $interval, $cancelUrl, $offer): bool => $offer === null)
        ->andReturn(redirect('https://checkout.dodopayments.test/session'));

    $this->actingAs($this->user->fresh())
        ->post(route('app.billing.checkout'))
        ->assertRedirect('https://checkout.dodopayments.test/session');
});

test('subscribing from a generic trial picks the newest coupon offer over a newer trial claim', function () {
    config(['trypost.self_hosted' => false]);
    $socials = Plan::where('slug', Slug::Socials)->firstOrFail();
    $socials->update(['dodo_monthly_product_id' => 'pdt_socials_monthly']);
    $this->account->update(['plan_id' => $socials->id, 'trial_ends_at' => now()->addDays(5)]);
    $blackFriday = Offer::factory()->blackFriday()->create();
    $this->account->offers()->attach($blackFriday, ['claimed_at' => now()->subDay()]);
    $this->account->offers()->attach(Offer::factory()->trial(14)->create(), ['claimed_at' => now()]);

    $this->mock(StartSubscriptionCheckout::class)
        ->shouldReceive('redirect')
        ->once()
        ->withArgs(fn ($account, $plan, $interval, $cancelUrl, $offer): bool => $offer?->is($blackFriday) === true)
        ->andReturn(redirect('https://checkout.dodopayments.test/session'));

    $this->actingAs($this->user->fresh())
        ->post(route('app.billing.checkout'))
        ->assertRedirect('https://checkout.dodopayments.test/session');
});

test('billing does not show the discount of a subscription that ended', function () {
    config(['trypost.self_hosted' => false]);
    fakeDodoBilling($this->account, ['type' => 'percentage', 'amount' => 5000, 'subscription_cycles' => null]);
    $this->account->subscriptions()->update(['status' => 'cancelled', 'ends_at' => now()->subDay()]);
    $this->account->update(['trial_ends_at' => now()->addDays(5)]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertInertia(fn ($page) => $page->where('discount', null)->where('onTrial', true));
});

test('changing plan during a generic trial subscribes to the picked plan through the checkout', function () {
    config(['trypost.self_hosted' => false]);
    $socials = Plan::where('slug', Slug::Socials)->firstOrFail();
    $workspaces = Plan::where('slug', Slug::Workspaces)->firstOrFail();
    $workspaces->update(['dodo_yearly_product_id' => 'pdt_workspaces_yearly']);
    $this->account->update(['plan_id' => $socials->id, 'trial_ends_at' => now()->addDays(5)]);

    $this->mock(StartSubscriptionCheckout::class)
        ->shouldReceive('redirect')
        ->once()
        ->withArgs(fn ($account, $plan, $interval, $cancelUrl, $offer, $origin): bool => $interval === Interval::Yearly
            && $plan->is($workspaces)
            && $origin === CheckoutOrigin::Billing)
        ->andReturn(redirect('https://checkout.dodopayments.test/session'));

    $this->actingAs($this->user->fresh())
        ->post(route('app.billing.change-plan'), ['plan_id' => $workspaces->id, 'interval' => 'yearly'])
        ->assertRedirect('https://checkout.dodopayments.test/session');
});

test('changing plan without a subscription or a trial sends the owner to Welcome', function () {
    config(['trypost.self_hosted' => false]);
    $workspaces = Plan::where('slug', Slug::Workspaces)->firstOrFail();

    $this->mock(StartSubscriptionCheckout::class)->shouldReceive('redirect')->never();

    $this->actingAs($this->user->fresh())
        ->post(route('app.billing.change-plan'), ['plan_id' => $workspaces->id, 'interval' => 'monthly'])
        ->assertRedirect(route('app.welcome.plan'));
});

test('processing is ready at once for a trial without a card from Welcome', function () {
    config(['trypost.self_hosted' => false]);
    $this->account->update(['trial_ends_at' => now()->addDays(7)]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.processing', ['from' => 'welcome']))
        ->assertInertia(fn ($page) => $page->where('ready', true)->where('returnsToBilling', false));

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.processing', ['from' => 'billing']))
        ->assertInertia(fn ($page) => $page->where('ready', false));
});

test('an amount discount is formatted in the user\'s language', function () {
    config(['trypost.self_hosted' => false]);
    $this->user->update(['locale' => 'pt-BR']);
    fakeDodoBilling($this->account, ['type' => 'flat', 'amount' => 1800, 'subscription_cycles' => null]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertInertia(fn ($page) => $page->where('discount.value', "US$\u{a0}18,00"));
});

test('processing waits for the plan of the new subscription before returning to billing', function () {
    config(['trypost.self_hosted' => false]);
    $socials = Plan::where('slug', Slug::Socials)->firstOrFail();
    $workspaces = Plan::where('slug', Slug::Workspaces)->firstOrFail();
    $workspaces->update(['dodo_monthly_product_id' => 'pdt_workspaces_monthly']);
    $this->account->update(['plan_id' => $socials->id]);
    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_upgrade',
        'status' => SubscriptionStatus::Active,
        'dodo_product_id' => 'pdt_workspaces_monthly',
    ]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.processing', ['from' => 'billing']))
        ->assertInertia(fn ($page) => $page->where('ready', false));

    $this->account->update(['plan_id' => $workspaces->id]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.processing', ['from' => 'billing']))
        ->assertInertia(fn ($page) => $page->where('ready', true));
});

test('an amount discount in a currency without cents keeps its value', function () {
    config(['trypost.self_hosted' => false]);
    fakeDodoBilling($this->account, ['type' => 'flat', 'amount' => 1000, 'subscription_cycles' => null], currency: 'JPY');

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertInertia(fn ($page) => $page->where('discount.value', '¥1,000'));
});

test('a trial without a card shows the trial, not the ended subscription before it', function () {
    config(['trypost.self_hosted' => false]);
    Subscription::factory()->for($this->account)->create([
        'dodo_subscription_id' => 'sub_ended',
        'status' => SubscriptionStatus::Cancelled,
        'dodo_product_id' => 'pdt_123',
        'ends_at' => now()->subMonth(),
    ]);
    $this->account->update(['plan_id' => Plan::where('slug', Slug::Socials)->value('id'), 'trial_ends_at' => now()->addDays(7)]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertInertia(fn ($page) => $page
            ->where('subscription', null)
            ->where('onTrial', true)
            ->where('hasSubscription', false)
        );
});

test('subscribe now never opens a checkout on an archived plan', function () {
    config(['trypost.self_hosted' => false]);
    $this->account->update(['plan_id' => Plan::where('slug', Slug::Workspace)->value('id'), 'trial_ends_at' => now()->addDays(5)]);

    $this->mock(StartSubscriptionCheckout::class)->shouldReceive('redirect')->never();

    $this->actingAs($this->user->fresh())
        ->post(route('app.billing.checkout'))
        ->assertRedirect(route('app.billing.index'));
});

test('billing index leaves out saved methods that are not cards', function () {
    config(['trypost.self_hosted' => false, 'services.dodo.api_key' => 'dodo_test_fake']);
    $this->account->forceFill(['dodo_customer_id' => 'cus_wallet'])->save();
    Subscription::factory()->for($this->account)->create(['dodo_subscription_id' => 'sub_wallet']);
    $api = config('trypost.dodo.api');
    Http::fake([
        "{$api}/subscriptions/sub_wallet" => Http::response(dodoSubscription('sub_wallet', 'cus_wallet', ['payment_method_id' => 'pm_wallet'])),
        "{$api}/customers/cus_wallet/payment-methods*" => Http::response(['items' => [
            ['payment_method_id' => 'pm_wallet', 'payment_method' => 'wallet', 'card' => null],
            ['payment_method_id' => 'pm_card', 'payment_method' => 'card', 'card' => ['card_network' => 'Visa', 'last4_digits' => '1111', 'expiry_month' => 1, 'expiry_year' => 2040]],
        ]]),
        "{$api}/payments*" => Http::response(['items' => []]),
    ]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.billing.index'))
        ->assertInertia(fn ($page) => $page
            ->has('paymentMethods', 1)
            ->where('paymentMethods.0.id', 'pm_card')
            ->where('paymentMethods.0.is_default', true)
        );
});
