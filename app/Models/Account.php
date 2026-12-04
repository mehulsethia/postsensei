<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Account\LifecycleStage;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Traits\HasUsage;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory, HasUsage, HasUuids;

    public static function postsCountCacheKey(string $accountId): string
    {
        return "account:{$accountId}:posts_count";
    }

    protected $hidden = [
        'dodo_customer_id',
    ];

    protected $fillable = [
        'owner_id',
        'name',
        'plan_id',
        'trial_ends_at',
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'onboarding_completed_at' => 'datetime',
        'onboarding_dismissed_at' => 'datetime',
        'onboarding_skipped_steps' => 'array',
        'lifecycle_stage' => LifecycleStage::class,
        'lifecycle_stage_changed_at' => 'datetime',
        'activated_at' => 'datetime',
        'first_paid_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function workspaces(): HasMany
    {
        return $this->hasMany(Workspace::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(Invite::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The account's current subscription: the latest one Dodo created for it. Ordered, not
     * `latestOfMany()`, which takes MAX() of the UUID key and PostgreSQL has none; the keys
     * are UUIDv7, so the id breaks a tie on `created_at` in creation order.
     */
    public function latestSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * The current subscription, from the eager-loaded `latestSubscription` when a list
     * loaded it, else read now (it is never cached, so a webhook's change shows at once).
     */
    public function subscription(): ?Subscription
    {
        if ($this->relationLoaded('latestSubscription')) {
            return $this->latestSubscription;
        }

        return $this->latestSubscription()->first();
    }

    /** A subscription that gives app access (`SubscriptionStatus::givesAccess()`). */
    public function subscribed(): bool
    {
        return (bool) $this->subscription()?->valid();
    }

    /**
     * The trial an offer starts without a card (`StartGenericTrial`): app access until
     * `trial_ends_at`, with nothing created at Dodo.
     */
    public function onGenericTrial(): bool
    {
        return filled($this->trial_ends_at) && $this->trial_ends_at->isFuture();
    }

    public function hasDodoCustomer(): bool
    {
        return filled($this->dodo_customer_id);
    }

    public function offers(): BelongsToMany
    {
        return $this->belongsToMany(Offer::class)->withPivot('claimed_at', 'redeemed_at');
    }

    /**
     * The offers this account used: a checkout with them became active or
     * trialing, or their trial without a card started.
     */
    public function redeemedOffers(): BelongsToMany
    {
        return $this->offers()->wherePivotNotNull('redeemed_at');
    }

    /**
     * The offer a checkout uses: the most recently claimed one the account may
     * still use. Without one it pays the full price. Subscribing from billing
     * leaves trials out, since it charges at once.
     */
    public function currentOffer(bool $withTrial = true): ?Offer
    {
        return $this->offers()
            ->availableTo($this)
            ->unless($withTrial, fn (Builder $query): Builder => $query->withoutTrial())
            ->orderByPivot('claimed_at', 'desc')
            ->first();
    }

    public function posts(): HasManyThrough
    {
        return $this->hasManyThrough(Post::class, Workspace::class);
    }

    public function socialAccounts(): HasManyThrough
    {
        return $this->hasManyThrough(SocialAccount::class, Workspace::class);
    }

    /**
     * The aggregates the lifecycle stage is resolved from: whether any channel
     * exists, whatever its status, and the first and last posts TryPost published.
     */
    public function scopeWithLifecycleActivity(Builder $query): Builder
    {
        $publishedByTryPost = fn (Builder $posts): Builder => $posts->createdInTryPost()->wentOut();

        return $query
            ->withExists('socialAccounts as has_social_account')
            ->withMin(['posts as first_published_at' => $publishedByTryPost], 'published_at')
            ->withMax(['posts as last_published_at' => $publishedByTryPost], 'published_at')
            ->withCasts([
                'has_social_account' => 'boolean',
                'first_published_at' => 'datetime',
                'last_published_at' => 'datetime',
            ]);
    }

    /**
     * A subscription created at that moment falls inside a trial without a
     * card the account redeemed from an offer, whenever its webhook arrives.
     */
    public function subscribedDuringTrialWithoutCard(CarbonInterface $subscribedAt): bool
    {
        return $this->redeemedOffers()
            ->where('offers.requires_card', false)
            ->get()
            ->contains(fn (Offer $offer): bool => $subscribedAt->lessThan(Carbon::parse($offer->pivot->redeemed_at)->addDays($offer->trial_days)));
    }

    /**
     * Never billed and never redeemed an offer: a no-card trial is a redeemed
     * offer, so it counts as the first subscription and trials do not stack.
     * A new subscription clears `trial_ends_at` (`SyncDodoSubscription`), so the
     * redemption is the record that lasts.
     */
    public function isFirstTimeSubscriber(): bool
    {
        return ! $this->hasHadBillableSubscription() && $this->redeemedOffers()->doesntExist();
    }

    public function hasHadBillableSubscription(): bool
    {
        $billable = collect(SubscriptionStatus::cases())
            ->filter(fn (SubscriptionStatus $status): bool => $status->becameBillable())
            ->map(fn (SubscriptionStatus $status): string => $status->value);

        return $this->subscriptions()->whereIn('status', $billable->values()->all())->exists();
    }

    /**
     * Charged at least once: `first_paid_at`, written by the first successful payment,
     * since a trial cancelled before its first charge leaves no other trace.
     */
    public function hasPaidSubscription(): bool
    {
        return filled($this->first_paid_at);
    }

    public function hasActiveSubscription(): bool
    {
        if (config('trypost.self_hosted')) {
            return true;
        }

        return $this->subscribed();
    }

    public function subscriptionStatus(): string
    {
        $subscription = $this->subscription();

        if (blank($subscription)) {
            return 'none';
        }

        if ($subscription->onGracePeriod()) {
            return 'canceled';
        }

        return $subscription->status->value;
    }

    /**
     * The plan holds the price of the current subscription: what a billing
     * checkout waits for, so Processing never returns to billing on the
     * plan the account had before.
     */
    public function planMatchesSubscription(): bool
    {
        $subscription = $this->validSubscription();

        return filled($subscription)
            && Plan::forDodoProducts([$subscription->dodo_product_id])->whereKey($this->plan_id)->exists();
    }

    /**
     * The subscription while it still gives access (what `subscribed()` checks).
     */
    public function validSubscription(): ?Subscription
    {
        $subscription = $this->subscription();

        if ($subscription?->valid()) {
            return $subscription;
        }

        return null;
    }

    public function hasAppAccess(): bool
    {
        if (config('trypost.self_hosted')) {
            return true;
        }

        return $this->subscribed() || $this->onGenericTrial();
    }

    public function workspaceLimit(): ?int
    {
        if (config('trypost.self_hosted')) {
            return null;
        }

        if ($this->plan === null) {
            return 1;
        }

        return $this->plan->workspace_limit;
    }

    public function canCreateWorkspace(): bool
    {
        if (config('trypost.self_hosted')) {
            return true;
        }

        $limit = $this->workspaceLimit();

        if ($limit === null) {
            return true;
        }

        return $this->workspaces()->count() < $limit;
    }

    public function isPastDue(): bool
    {
        if (config('trypost.self_hosted')) {
            return false;
        }

        return (bool) $this->subscription()?->pastDue();
    }

    public function isOnTrial(): bool
    {
        return $this->onGenericTrial() || (bool) $this->subscription()?->onTrial();
    }

    public function activeTrialEndsAt(): ?CarbonInterface
    {
        $subscription = $this->subscription();

        if ($subscription?->onTrial()) {
            return $subscription->trial_ends_at;
        }

        if ($this->onGenericTrial()) {
            return $this->trial_ends_at;
        }

        return null;
    }
}
