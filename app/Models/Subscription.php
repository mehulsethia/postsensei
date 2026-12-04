<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Billing\SubscriptionStatus;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An account's Dodo Payments subscription, kept in step by its webhooks
 * (`SyncDodoSubscription`). The account's plan follows it.
 */
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'dodo_subscription_id',
        'dodo_product_id',
        'status',
        'trial_ends_at',
        'next_billing_at',
        'cancel_at_next_billing_date',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'trial_ends_at' => 'datetime',
            'next_billing_at' => 'datetime',
            'cancel_at_next_billing_date' => 'boolean',
            'ends_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** Gives app access: active, or a failed renewal Dodo still retries. */
    public function valid(): bool
    {
        return $this->status->givesAccess();
    }

    public function onTrial(): bool
    {
        return $this->valid() && filled($this->trial_ends_at) && $this->trial_ends_at->isFuture();
    }

    public function pastDue(): bool
    {
        return $this->status === SubscriptionStatus::PastDue;
    }

    /** Cancelled by its owner but paid until the end of the period. */
    public function onGracePeriod(): bool
    {
        return $this->valid() && $this->cancel_at_next_billing_date;
    }

    public function becameBillable(): bool
    {
        return $this->status->becameBillable();
    }
}
