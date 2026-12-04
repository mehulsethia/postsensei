<?php

declare(strict_types=1);

use App\Actions\Account\CancelAccountSubscription;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Account;
use App\Models\Subscription;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.dodo.api_key' => 'dodo_test_fake']);
});

test('cancel succeeds when there is no subscription', function () {
    Http::fake();

    expect(CancelAccountSubscription::execute(Account::factory()->create()))->toBeTrue();

    Http::assertNothingSent();
});

test('cancel ends the live subscription at Dodo at once', function () {
    $account = Account::factory()->create();
    $subscription = Subscription::factory()->for($account)->create(['dodo_subscription_id' => 'sub_live']);
    Http::fake([config('trypost.dodo.api').'/subscriptions/sub_live' => Http::response(dodoSubscription('sub_live', 'cus_x', ['status' => 'cancelled']))]);

    expect(CancelAccountSubscription::execute($account))->toBeTrue()
        ->and($subscription->fresh()->status)->toBe(SubscriptionStatus::Cancelled);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
        && $request['status'] === 'cancelled'
        && str_ends_with($request->url(), '/subscriptions/sub_live'));
});

test('cancel returns false when Dodo refuses, and keeps the subscription', function () {
    $account = Account::factory()->create();
    $subscription = Subscription::factory()->for($account)->create();
    Http::fake([config('trypost.dodo.api').'/*' => Http::response(['code' => 'INTERNAL_SERVER_ERROR', 'message' => 'Down'], 503)]);

    expect(CancelAccountSubscription::execute($account))->toBeFalse()
        ->and($subscription->fresh()->status)->toBe(SubscriptionStatus::Active);
});

test('cancel skips a subscription that already ended', function () {
    $account = Account::factory()->create();
    Subscription::factory()->for($account)->status(SubscriptionStatus::Expired)->create();
    Http::fake();

    expect(CancelAccountSubscription::execute($account))->toBeTrue();

    Http::assertNothingSent();
});
