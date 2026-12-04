<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Enums\Billing\SubscriptionStatus;
use App\Models\Account;
use App\Services\Billing\DodoClient;
use Illuminate\Support\Facades\Log;
use Throwable;

class CancelAccountSubscription
{
    /**
     * Cancels the account's live Dodo subscription at once, before local teardown, so a
     * deleted account is never charged again. Nothing to do without one, or when it already
     * ended.
     *
     * @return bool false when Dodo refused or could not be reached (nothing local should be deleted)
     */
    public static function execute(Account $account): bool
    {
        $subscription = $account->subscription();

        if (blank($subscription) || $subscription->status->clearsPlan()) {
            return true;
        }

        try {
            app(DodoClient::class)->updateSubscription($subscription->dodo_subscription_id, [
                'status' => SubscriptionStatus::Cancelled->value,
                'cancel_reason' => 'cancelled_by_customer',
            ]);

            $subscription->update(['status' => SubscriptionStatus::Cancelled, 'ends_at' => now()]);

            return true;
        } catch (Throwable $e) {
            Log::warning('Failed to cancel the Dodo subscription during account delete', [
                'account_id' => $account->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
