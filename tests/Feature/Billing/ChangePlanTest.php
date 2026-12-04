<?php

declare(strict_types=1);

use App\Enums\Plan\Slug;
use App\Enums\User\Locale;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['trypost.self_hosted' => false]);

    $this->socials = Plan::where('slug', Slug::Socials)->firstOrFail();
    $this->socials->update([
        'dodo_monthly_product_id' => 'pdt_socials_monthly',
        'dodo_yearly_product_id' => 'pdt_socials_yearly',
    ]);

    $this->workspaces = Plan::where('slug', Slug::Workspaces)->firstOrFail();
    $this->workspaces->update([
        'dodo_monthly_product_id' => 'pdt_workspaces_monthly',
        'dodo_yearly_product_id' => 'pdt_workspaces_yearly',
    ]);
});

/**
 * An owner with a workspace and a Dodo subscription `sub_plan` on the given product, and Dodo
 * answering its change-plan and its read with the subscription now on `$after` in `$status`.
 */
function ownerChangingPlan(Closure $withWorkspace, string $product, string $after, string $status = 'active', int $changeStatus = 200): User
{
    config(['services.dodo.api_key' => 'dodo_test_fake']);
    $user = User::factory()->create();
    $withWorkspace($user);
    $user->account->forceFill(['dodo_customer_id' => 'cus_plan'])->save();
    Subscription::factory()->for($user->account)->create(['dodo_subscription_id' => 'sub_plan', 'dodo_product_id' => $product]);

    $api = config('trypost.dodo.api');

    Http::fake([
        "{$api}/subscriptions/sub_plan/change-plan" => Http::response(['code' => $changeStatus === 200 ? null : 'PAYMENT_FAILED', 'message' => 'Card declined'], $changeStatus),
        "{$api}/subscriptions/sub_plan" => Http::response(dodoSubscription('sub_plan', 'cus_plan', ['product_id' => $after, 'status' => $status])),
    ]);

    return $user->fresh();
}

function changePlanRequest(): ?Request
{
    return collect(Http::recorded())->map(fn (array $pair): Request => $pair[0])->first(fn (Request $request): bool => str_ends_with($request->url(), '/change-plan'));
}

$withWorkspace = function (User $user): Workspace {
    $workspace = Workspace::factory()->create([
        'account_id' => $user->account_id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    return $workspace;
};

test('a non-owner cannot change the plan', function () use ($withWorkspace) {
    $owner = User::factory()->create();
    $workspace = $withWorkspace($owner);
    subscribeAccount($owner->account);

    $member = User::factory()->create(['account_id' => $owner->account_id]);
    $workspace->members()->attach($member->id, membershipPivot('member'));
    $member->update(['current_workspace_id' => $workspace->id]);

    $this->actingAs($member->fresh())
        ->post(route('app.billing.change-plan'), [
            'plan_id' => $this->workspaces->id,
            'interval' => 'monthly',
        ])
        ->assertForbidden();
});

test('an archived plan is rejected', function () use ($withWorkspace) {
    $user = User::factory()->create();
    $withWorkspace($user);
    subscribeAccount($user->account);
    $legacy = Plan::where('slug', Slug::Workspace)->firstOrFail();

    $this->actingAs($user->fresh())
        ->post(route('app.billing.change-plan'), [
            'plan_id' => $legacy->id,
            'interval' => 'monthly',
        ])
        ->assertSessionHasErrors('plan_id');
});

test('downgrading is denied while the account holds more workspaces than the target allows', function () {
    $user = User::factory()->create();
    $account = $user->account;
    $account->update(['plan_id' => $this->workspaces->id]);

    Workspace::factory()->count(2)->create([
        'account_id' => $account->id,
        'user_id' => $user->id,
    ]);

    subscribeAccount($account);

    $response = Gate::forUser($user)->inspect('swapPlan', [$account->fresh(), $this->socials]);

    expect($response->denied())->toBeTrue()
        ->and($response->message())->toBe(__('billing.flash.too_many_workspaces', [
            'count' => 2,
            'limit' => 1,
        ]));
});

test('change-plan flashes when the account holds more workspaces than the target allows', function () use ($withWorkspace) {
    $user = User::factory()->create();
    $account = $user->account;
    $account->update(['plan_id' => $this->workspaces->id]);

    $withWorkspace($user);
    Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $user->id,
    ]);

    subscribeAccount($account);

    $this->actingAs($user->fresh())
        ->from(route('app.billing.index'))
        ->post(route('app.billing.change-plan'), [
            'plan_id' => $this->socials->id,
            'interval' => 'monthly',
        ])
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHas('flash.error', __('billing.flash.too_many_workspaces', [
            'count' => 2,
            'limit' => 1,
        ]));

    expect($account->fresh()->plan_id)->toBe($this->workspaces->id);
});

test('downgrading is allowed once the account is inside the target limit', function () {
    $user = User::factory()->create();
    $account = $user->account;
    $account->update(['plan_id' => $this->workspaces->id]);

    subscribeAccount($account);

    $response = Gate::forUser($user)->inspect('swapPlan', [$account->fresh(), $this->socials]);

    expect($response->allowed())->toBeTrue();
});

test('billing lists socials as denied when the account has too many workspaces', function () use ($withWorkspace) {
    $user = User::factory()->create();
    $account = $user->account;
    $account->update(['plan_id' => $this->workspaces->id]);

    $withWorkspace($user);
    Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $user->id,
    ]);

    subscribeAccount($account);

    $this->actingAs($user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/account/Billing', false)
            ->where('workspaceCount', 2)
            ->where('plans.0.id', $this->socials->id)
            ->where('plans.0.workspace_limit', 1)
            ->has('plans', 2)
        );
});

test('plan change actions exist in every locale', function (string $locale) {
    expect(__('billing.plans.upgrade', ['plan' => 'Workspaces'], $locale))
        ->not->toBe('billing.plans.upgrade')
        ->toContain('Workspaces')
        ->and(__('billing.plans.downgrade', ['plan' => 'Socials'], $locale))
        ->not->toBe('billing.plans.downgrade')
        ->toContain('Socials');
})->with(Locale::values());

test('english plan change actions say upgrade and downgrade instead of choose', function () {
    expect(__('billing.plans.upgrade', ['plan' => 'Workspaces']))
        ->toBe('Upgrade to Workspaces')
        ->and(__('billing.plans.downgrade', ['plan' => 'Socials']))
        ->toBe('Downgrade to Socials')
        ->and(__('billing.plans.select', ['plan' => 'Workspaces']))
        ->toBe('Choose Workspaces');
});

test('cloud requests share plans for the workspace upgrade paywall', function () use ($withWorkspace) {
    $user = User::factory()->create();
    $account = $user->account;
    $account->update(['plan_id' => $this->socials->id]);
    $withWorkspace($user);
    subscribeAccount($account);

    $this->actingAs($user->fresh())
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('plans', 2)
            ->where('workspaceCount', 1)
            ->where('plans.0.slug', 'socials')
            ->where('plans.1.slug', 'workspaces')
        );
});

test('change-plan moves the subscription to the product at Dodo and writes plan_id', function () use ($withWorkspace) {
    $user = ownerChangingPlan($withWorkspace, 'pdt_socials_monthly', 'pdt_workspaces_monthly');

    $this->actingAs($user)
        ->post(route('app.billing.change-plan'), ['plan_id' => $this->workspaces->id, 'interval' => 'monthly'])
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHas('flash.success');

    expect(changePlanRequest()->data())->toMatchArray([
        'product_id' => 'pdt_workspaces_monthly',
        'quantity' => 1,
        'proration_billing_mode' => 'prorated_immediately',
        'on_payment_failure' => 'prevent_change',
    ])
        ->and($user->account->fresh()->plan_id)->toBe($this->workspaces->id)
        ->and($user->account->subscription()->dodo_product_id)->toBe('pdt_workspaces_monthly');
});

test('a change to a yearly product removes the discount, so an offer never discounts a whole year', function () use ($withWorkspace) {
    $user = ownerChangingPlan($withWorkspace, 'pdt_socials_monthly', 'pdt_socials_yearly');

    $this->actingAs($user)->post(route('app.billing.change-plan'), ['plan_id' => $this->socials->id, 'interval' => 'yearly']);

    expect(changePlanRequest()->data())->toMatchArray(['product_id' => 'pdt_socials_yearly', 'discount_codes' => []]);
});

test('a change to a monthly product keeps the discount the owner still has', function () use ($withWorkspace) {
    $user = ownerChangingPlan($withWorkspace, 'pdt_socials_monthly', 'pdt_workspaces_monthly');

    $this->actingAs($user)->post(route('app.billing.change-plan'), ['plan_id' => $this->workspaces->id, 'interval' => 'monthly']);

    expect(changePlanRequest()->data())->not->toHaveKey('discount_codes');
});

test('change-plan downgrades Workspaces to Socials', function () use ($withWorkspace) {
    $user = ownerChangingPlan($withWorkspace, 'pdt_workspaces_monthly', 'pdt_socials_monthly');
    $user->account->update(['plan_id' => $this->workspaces->id]);

    $this->actingAs($user)->post(route('app.billing.change-plan'), ['plan_id' => $this->socials->id, 'interval' => 'monthly']);

    expect($user->account->fresh()->plan_id)->toBe($this->socials->id);
});

test('change-plan writes plan_id without calling Dodo when the subscription is already on that product', function () use ($withWorkspace) {
    $user = ownerChangingPlan($withWorkspace, 'pdt_workspaces_monthly', 'pdt_workspaces_monthly');

    $this->actingAs($user)->post(route('app.billing.change-plan'), ['plan_id' => $this->workspaces->id, 'interval' => 'monthly']);

    expect(changePlanRequest())->toBeNull()
        ->and($user->account->fresh()->plan_id)->toBe($this->workspaces->id);
});

test('change-plan does not write plan_id while the subscription is past due', function () use ($withWorkspace) {
    $user = ownerChangingPlan($withWorkspace, 'pdt_socials_monthly', 'pdt_workspaces_monthly', 'past_due');

    $this->actingAs($user)->post(route('app.billing.change-plan'), ['plan_id' => $this->workspaces->id, 'interval' => 'monthly'])
        ->assertRedirect(route('app.billing.index'));

    expect($user->account->fresh()->plan_id)->not->toBe($this->workspaces->id);
});

test('a change Dodo refuses (the charge failed) keeps the plan and says why', function () use ($withWorkspace) {
    $user = ownerChangingPlan($withWorkspace, 'pdt_socials_monthly', 'pdt_socials_monthly', changeStatus: 422);
    $user->account->update(['plan_id' => $this->socials->id]);

    $this->actingAs($user)
        ->post(route('app.billing.change-plan'), ['plan_id' => $this->workspaces->id, 'interval' => 'monthly'])
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHas('flash.error', __('billing.flash.plan_change_failed'));

    expect($user->account->fresh()->plan_id)->toBe($this->socials->id);
});
