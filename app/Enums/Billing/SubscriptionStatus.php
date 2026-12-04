<?php

declare(strict_types=1);

namespace App\Enums\Billing;

/**
 * A Dodo Payments subscription's status, as its API and webhooks send it
 * (https://docs.dodopayments.com/api-reference/subscriptions/get-subscriptions).
 */
enum SubscriptionStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case PastDue = 'past_due';
    case OnHold = 'on_hold';
    case Paused = 'paused';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
    case Expired = 'expired';

    /**
     * Gives app access. A failed renewal keeps it while Dodo retries (`past_due`), as it did
     * with the Stripe grace it replaces; `on_hold` means the retries ran out and a new card is needed.
     */
    public function givesAccess(): bool
    {
        return match ($this) {
            self::Active, self::PastDue => true,
            self::Pending, self::OnHold, self::Paused, self::Cancelled, self::Failed, self::Expired => false,
        };
    }

    /**
     * The account's plan follows the subscription in these statuses.
     */
    public function setsPlan(): bool
    {
        return $this === self::Active;
    }

    /**
     * The paid subscription is gone, so the account's plan is cleared. `past_due` and
     * `on_hold` keep it: the owner can still pay and keep what they had.
     */
    public function clearsPlan(): bool
    {
        return match ($this) {
            self::Cancelled, self::Failed, self::Expired => true,
            self::Pending, self::Active, self::PastDue, self::OnHold, self::Paused => false,
        };
    }

    /**
     * Ever charged or set up to be: `pending` and `failed` never got past the first payment.
     */
    public function becameBillable(): bool
    {
        return match ($this) {
            self::Pending, self::Failed => false,
            self::Active, self::PastDue, self::OnHold, self::Paused, self::Cancelled, self::Expired => true,
        };
    }
}
