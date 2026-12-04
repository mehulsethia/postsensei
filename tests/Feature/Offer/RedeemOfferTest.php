<?php

declare(strict_types=1);

use App\Actions\Billing\SyncDodoSubscription;
use App\Models\Account;
use App\Models\Offer;
use App\Models\User;
use App\Support\Billing\DodoCheckout;

beforeEach(function () {
    $this->account = Account::factory()->create(['dodo_customer_id' => 'cus_offer123']);
    $this->account->update(['owner_id' => User::factory()->create(['account_id' => $this->account->id])->id]);
    $this->offer = Offer::factory()->limitedTo(1)->create();
});

/**
 * Syncs the account's Dodo subscription `sub_offer` in the given status, taken with the offer.
 */
function syncSubscriptionWithOffer(Account $account, ?string $offerId, string $status = 'active', int $trialDays = 0): void
{
    SyncDodoSubscription::execute($account, dodoSubscription('sub_offer', 'cus_offer123', [
        'status' => $status,
        'trial_period_days' => $trialDays,
        'metadata' => array_filter([DodoCheckout::OFFER_METADATA_KEY => $offerId]),
    ]));
}

test('marks the claimed offer redeemed', function () {
    $this->account->offers()->attach($this->offer, ['claimed_at' => now()]);

    syncSubscriptionWithOffer($this->account, $this->offer->id);

    expect($this->account->offers()->first()->pivot->redeemed_at)->not->toBeNull();
});

test('does not overwrite an earlier redemption', function () {
    $redeemedAt = now()->subMonth()->startOfSecond();
    $this->account->offers()->attach($this->offer, ['claimed_at' => $redeemedAt, 'redeemed_at' => $redeemedAt]);

    syncSubscriptionWithOffer($this->account, $this->offer->id);

    expect($this->account->offers()->first()->pivot->redeemed_at)->toEqual($redeemedAt->toDateTimeString());
});

test('ignores a subscription without offer metadata', function () {
    $this->account->offers()->attach($this->offer, ['claimed_at' => now()]);

    syncSubscriptionWithOffer($this->account, null);

    expect($this->account->offers()->first()->pivot->redeemed_at)->toBeNull();
});

test('ignores an offer the account never claimed', function () {
    $other = Account::factory()->create();
    $other->offers()->attach($this->offer, ['claimed_at' => now()]);

    syncSubscriptionWithOffer($this->account, $this->offer->id);

    expect($this->account->offers()->count())->toBe(0)
        ->and($other->offers()->first()->pivot->redeemed_at)->toBeNull();
});

test('a redeemed offer uses up a place', function () {
    $this->account->offers()->attach($this->offer, ['claimed_at' => now()]);

    syncSubscriptionWithOffer($this->account, $this->offer->id);

    expect(Offer::available()->whereKey($this->offer->id)->exists())->toBeFalse();
});

test('a pending subscription does not redeem the offer', function () {
    $this->account->offers()->attach($this->offer, ['claimed_at' => now()]);

    syncSubscriptionWithOffer($this->account, $this->offer->id, 'pending');

    expect($this->account->offers()->first()->pivot->redeemed_at)->toBeNull();
});

test('the offer is redeemed once a pending subscription becomes active', function () {
    $this->account->offers()->attach($this->offer, ['claimed_at' => now()]);

    syncSubscriptionWithOffer($this->account, $this->offer->id, 'pending');
    syncSubscriptionWithOffer($this->account, $this->offer->id);

    expect($this->account->offers()->first()->pivot->redeemed_at)->not->toBeNull();
});

test('a subscription on a trial redeems the offer', function () {
    $this->account->offers()->attach($this->offer, ['claimed_at' => now()]);

    syncSubscriptionWithOffer($this->account, $this->offer->id, trialDays: 7);

    expect($this->account->offers()->first()->pivot->redeemed_at)->not->toBeNull();
});

test('ignores offer metadata that is not an offer id', function () {
    $this->account->offers()->attach($this->offer, ['claimed_at' => now()]);

    syncSubscriptionWithOffer($this->account, 'not-a-uuid');

    expect($this->account->offers()->first()->pivot->redeemed_at)->toBeNull();
});
