<?php

declare(strict_types=1);

namespace App\Actions\Lifecycle;

use App\Enums\Lifecycle\CheckInStep;
use App\Enums\Lifecycle\LifecycleEmailType;
use App\Enums\Post\Status;
use App\Mail\Lifecycle\CheckInMail;
use App\Mail\Lifecycle\FounderMail;
use App\Mail\Lifecycle\StoppedPostingMail;
use App\Mail\Lifecycle\TrialEndingMail;
use App\Mail\Lifecycle\WelcomeMail;
use App\Models\Account;
use App\Models\LifecycleEmail;
use App\Models\Plan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the founder emails that are due (run every 15 minutes by
 * `lifecycle-emails:send`). Only account owners get them, only while their
 * "Tips from the founder" switch is on, and at most one a day, except the trial
 * reminder, which goes on time whatever else went out. Each one is recorded in
 * `lifecycle_emails`, which is what keeps it from going twice.
 *
 * - Welcome: from 10 minutes after signup, for up to 3 days.
 * - Check-in: 3 to 7 days after signup, asking for the step the owner is missing
 *   (a channel, then a first post); never sent to an owner who has done both.
 * - Trial ending: within the 2 days before a trial ends. A card trial is charged
 *   when it ends, so the email says when and how much; a trial without a card asks
 *   the owner to subscribe. Skipped when the owner already cancelled.
 * - Stopped posting: an owner who posted before has had nothing created or
 *   published for 14 days and nothing scheduled ahead; once per quiet spell.
 */
class SendLifecycleEmails
{
    public const WELCOME_AFTER_MINUTES = 10;

    public const WELCOME_WITHIN_DAYS = 3;

    public const CHECK_IN_AFTER_DAYS = 3;

    public const CHECK_IN_WITHIN_DAYS = 7;

    public const TRIAL_ENDING_WITHIN_HOURS = 48;

    public const STOPPED_POSTING_AFTER_DAYS = 14;

    /** Returns how many emails it sent. */
    public static function execute(): int
    {
        if (! config('trypost.lifecycle_emails.enabled')) {
            return 0;
        }

        $sent = 0;

        User::query()
            ->whereIn('id', Account::query()->select('owner_id'))
            ->with(['account.plan', 'account.latestSubscription', 'notificationPreference'])
            ->chunkById(200, function ($owners) use (&$sent): void {
                foreach ($owners as $owner) {
                    if (self::sendDueEmail($owner)) {
                        $sent++;
                    }
                }
            });

        return $sent;
    }

    private static function sendDueEmail(User $owner): bool
    {
        $account = $owner->account;

        if (blank($account) || ! $owner->wantsProductTips()) {
            return false;
        }

        $trialEnding = self::trialEndingMail($owner, $account);

        if (filled($trialEnding)) {
            return self::send($owner, LifecycleEmailType::TrialEnding, $trialEnding);
        }

        if (self::sentWithin($owner, now()->subDay())) {
            return false;
        }

        $mail = self::nextMail($owner, $account);

        if (blank($mail)) {
            return false;
        }

        return self::send($owner, $mail[0], $mail[1]);
    }

    /**
     * @return array{0: LifecycleEmailType, 1: FounderMail}|null
     */
    private static function nextMail(User $owner, Account $account): ?array
    {
        if (self::welcomeIsDue($owner)) {
            return [LifecycleEmailType::Welcome, new WelcomeMail($owner)];
        }

        $step = self::checkInStep($owner, $account);

        if (filled($step)) {
            return [LifecycleEmailType::CheckIn, new CheckInMail($owner, $step)];
        }

        if (self::stoppedPostingIsDue($owner, $account)) {
            return [LifecycleEmailType::StoppedPosting, new StoppedPostingMail($owner)];
        }

        return null;
    }

    private static function welcomeIsDue(User $owner): bool
    {
        if ($owner->created_at->isAfter(now()->subMinutes(self::WELCOME_AFTER_MINUTES))) {
            return false;
        }

        if ($owner->created_at->isBefore(now()->subDays(self::WELCOME_WITHIN_DAYS))) {
            return false;
        }

        return ! self::hasReceived($owner, LifecycleEmailType::Welcome);
    }

    private static function checkInStep(User $owner, Account $account): ?CheckInStep
    {
        if ($owner->created_at->isAfter(now()->subDays(self::CHECK_IN_AFTER_DAYS))) {
            return null;
        }

        if ($owner->created_at->isBefore(now()->subDays(self::CHECK_IN_WITHIN_DAYS))) {
            return null;
        }

        if (! $account->hasAppAccess() || self::hasReceived($owner, LifecycleEmailType::CheckIn)) {
            return null;
        }

        if ($account->socialAccounts()->doesntExist()) {
            return CheckInStep::ConnectChannel;
        }

        if ($account->posts()->createdInTryPost()->doesntExist()) {
            return CheckInStep::SchedulePost;
        }

        return null;
    }

    private static function stoppedPostingIsDue(User $owner, Account $account): bool
    {
        if (! $account->hasAppAccess() || $account->socialAccounts()->doesntExist()) {
            return false;
        }

        $lastActivity = self::lastPostingActivity($account);

        if (blank($lastActivity) || $lastActivity->isAfter(now()->subDays(self::STOPPED_POSTING_AFTER_DAYS))) {
            return false;
        }

        $hasUpcomingPost = $account->posts()
            ->where('posts.status', Status::Scheduled)
            ->where('posts.scheduled_at', '>', now())
            ->exists();

        if ($hasUpcomingPost) {
            return false;
        }

        return LifecycleEmail::query()
            ->whereBelongsTo($owner)
            ->where('type', LifecycleEmailType::StoppedPosting)
            ->where('created_at', '>', $lastActivity)
            ->doesntExist();
    }

    /** The latest post the account created in PostSensei or published, whichever is later. */
    private static function lastPostingActivity(Account $account): ?CarbonInterface
    {
        $lastPublished = $account->posts()->createdInTryPost()->whereNotNull('posts.published_at')->max('posts.published_at');

        if (blank($lastPublished)) {
            return null;
        }

        $lastCreated = $account->posts()->createdInTryPost()->max('posts.created_at');

        return collect([$lastPublished, $lastCreated])
            ->filter()
            ->map(fn (mixed $value): CarbonInterface => CarbonImmutable::parse((string) $value))
            ->max();
    }

    private static function trialEndingMail(User $owner, Account $account): ?TrialEndingMail
    {
        $subscription = $account->subscription();

        if (filled($subscription) && $subscription->onTrial()) {
            if ($subscription->cancel_at_next_billing_date || ! self::endsSoon($subscription->trial_ends_at)) {
                return null;
            }

            $plan = Plan::query()->forDodoProducts([$subscription->dodo_product_id])->first();

            if (blank($plan) || self::trialReminderSent($owner, $subscription->trial_ends_at)) {
                return null;
            }

            $yearly = $plan->dodo_yearly_product_id === $subscription->dodo_product_id;

            return new TrialEndingMail($owner, $subscription->trial_ends_at, true, $plan->name, self::price($plan, $yearly));
        }

        if (! $account->onGenericTrial() || $account->subscribed() || ! self::endsSoon($account->trial_ends_at)) {
            return null;
        }

        $plan = $account->plan;

        if (blank($plan) || self::trialReminderSent($owner, $account->trial_ends_at)) {
            return null;
        }

        return new TrialEndingMail($owner, $account->trial_ends_at, false, $plan->name, self::price($plan, false));
    }

    private static function endsSoon(?CarbonInterface $endsAt): bool
    {
        if (blank($endsAt) || $endsAt->isPast()) {
            return false;
        }

        return $endsAt->isBefore(now()->addHours(self::TRIAL_ENDING_WITHIN_HOURS));
    }

    /** A reminder already went out for this trial: within the window before it ends. */
    private static function trialReminderSent(User $owner, CarbonInterface $endsAt): bool
    {
        return LifecycleEmail::query()
            ->whereBelongsTo($owner)
            ->where('type', LifecycleEmailType::TrialEnding)
            ->where('created_at', '>=', $endsAt->copy()->subHours(self::TRIAL_ENDING_WITHIN_HOURS))
            ->exists();
    }

    /** The plan's list price, as the pricing page writes it ("$19 a month"). */
    private static function price(Plan $plan, bool $yearly): string
    {
        $slug = $plan->slug->value;

        if ($yearly) {
            return trans("billing.subscribe.prices.{$slug}.yearly", [], 'en').' a year';
        }

        return trans("billing.subscribe.prices.{$slug}.monthly", [], 'en').' a month';
    }

    private static function hasReceived(User $owner, LifecycleEmailType $type): bool
    {
        return LifecycleEmail::query()->whereBelongsTo($owner)->where('type', $type)->exists();
    }

    private static function sentWithin(User $owner, CarbonInterface $since): bool
    {
        return LifecycleEmail::query()->whereBelongsTo($owner)->where('created_at', '>=', $since)->exists();
    }

    /**
     * Records the email, then queues it in English (the founder emails have no other
     * language), whatever the user's language is.
     */
    private static function send(User $owner, LifecycleEmailType $type, FounderMail $mail): bool
    {
        LifecycleEmail::create(['user_id' => $owner->id, 'type' => $type]);

        Mail::to($owner)->locale('en')->send($mail);

        return true;
    }
}
