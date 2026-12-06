<?php

declare(strict_types=1);

use App\Actions\Lifecycle\SendLifecycleEmails;
use App\Enums\Lifecycle\CheckInStep;
use App\Enums\Lifecycle\LifecycleEmailType;
use App\Enums\Plan\Slug;
use App\Mail\Lifecycle\CheckInMail;
use App\Mail\Lifecycle\StoppedPostingMail;
use App\Mail\Lifecycle\TrialEndingMail;
use App\Mail\Lifecycle\WelcomeMail;
use App\Models\Account;
use App\Models\LifecycleEmail;
use App\Models\NotificationPreference;
use App\Models\Plan;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    config(['trypost.lifecycle_emails.enabled' => true]);
    Mail::fake();
});

/** An account owner who signed up `$age` ago, with one workspace. */
function lifecycleOwner(DateInterval|string $age = '1 hour'): User
{
    $owner = User::factory()->create(['created_at' => now()->sub($age)]);
    $workspace = Workspace::factory()->create(['account_id' => $owner->account_id]);
    $owner->update(['current_workspace_id' => $workspace->id]);

    return $owner->refresh();
}

function lifecycleChannel(User $owner): SocialAccount
{
    return SocialAccount::factory()->create(['workspace_id' => $owner->current_workspace_id]);
}

test('nothing is sent while the founder emails are off', function () {
    config(['trypost.lifecycle_emails.enabled' => false]);
    lifecycleOwner();

    expect(SendLifecycleEmails::execute())->toBe(0);
    Mail::assertNothingQueued();
});

test('a new owner gets the welcome once, from the founder, in English', function () {
    $owner = lifecycleOwner();
    $owner->update(['locale' => 'de']);

    SendLifecycleEmails::execute();
    SendLifecycleEmails::execute();

    Mail::assertQueued(WelcomeMail::class, 1);
    Mail::assertQueued(WelcomeMail::class, function (WelcomeMail $mail) use ($owner): bool {
        return $mail->hasTo($owner->email)
            && $mail->locale === 'en'
            && $mail->hasFrom((string) config('mail.from.address'), 'Mehul from PostSensei');
    });
    expect(LifecycleEmail::whereBelongsTo($owner)->where('type', LifecycleEmailType::Welcome)->count())->toBe(1);
});

test('the welcome waits ten minutes after signup and stops after three days', function () {
    lifecycleOwner('2 minutes');
    lifecycleOwner('4 days');

    SendLifecycleEmails::execute();

    Mail::assertNotQueued(WelcomeMail::class);
});

test('invited members never get the founder emails', function () {
    $owner = lifecycleOwner('1 day');
    LifecycleEmail::factory()->create(['user_id' => $owner->id]);
    $member = User::factory()->create(['account_id' => $owner->account_id, 'created_at' => now()->subHour()]);

    SendLifecycleEmails::execute();

    Mail::assertNotQueued(WelcomeMail::class, fn (WelcomeMail $mail): bool => $mail->hasTo($member->email));
});

test('an owner who switched tips off gets nothing', function () {
    $owner = lifecycleOwner();
    NotificationPreference::create(['user_id' => $owner->id, 'product_tips' => false]);

    SendLifecycleEmails::execute();

    Mail::assertNothingQueued();
});

test('the check-in asks for a channel, then for a first post, and skips owners who did both', function () {
    $noChannel = lifecycleOwner('4 days');
    $noPost = lifecycleOwner('4 days');
    lifecycleChannel($noPost);
    $posting = lifecycleOwner('4 days');
    $channel = lifecycleChannel($posting);
    Post::factory()->forAccount($channel)->draft()->create(['user_id' => $posting->id]);

    foreach ([$noChannel, $noPost, $posting] as $owner) {
        LifecycleEmail::factory()->create(['user_id' => $owner->id, 'created_at' => now()->subDays(4)]);
    }

    SendLifecycleEmails::execute();

    Mail::assertQueued(CheckInMail::class, 2);
    Mail::assertQueued(CheckInMail::class, fn (CheckInMail $mail): bool => $mail->hasTo($noChannel->email) && $mail->step === CheckInStep::ConnectChannel);
    Mail::assertQueued(CheckInMail::class, fn (CheckInMail $mail): bool => $mail->hasTo($noPost->email) && $mail->step === CheckInStep::SchedulePost);
});

test('at most one founder email goes out a day', function () {
    $owner = lifecycleOwner('4 days');
    LifecycleEmail::factory()->create(['user_id' => $owner->id, 'created_at' => now()->subHours(3)]);

    SendLifecycleEmails::execute();

    Mail::assertNotQueued(CheckInMail::class);
});

test('a card trial ending in two days says when and how much it charges', function () {
    config(['trypost.self_hosted' => false]);
    $owner = lifecycleOwner('5 days');
    LifecycleEmail::factory()->create(['user_id' => $owner->id, 'created_at' => now()->subHours(2)]);
    $plan = Plan::where('slug', Slug::Socials)->firstOrFail();
    $plan->update(['dodo_monthly_product_id' => 'pdt_month']);
    Subscription::factory()->for($owner->account)->create([
        'dodo_product_id' => 'pdt_month',
        'trial_ends_at' => now()->addDays(2)->subHour(),
    ]);

    SendLifecycleEmails::execute();
    SendLifecycleEmails::execute();

    Mail::assertQueued(TrialEndingMail::class, 1);
    Mail::assertQueued(TrialEndingMail::class, fn (TrialEndingMail $mail): bool => $mail->cardOnFile
        && $mail->planName === $plan->name
        && $mail->price === '$19 a month');
});

test('a trial the owner cancelled, or that ends later, gets no reminder', function () {
    config(['trypost.self_hosted' => false]);
    Plan::where('slug', Slug::Socials)->firstOrFail()->update(['dodo_monthly_product_id' => 'pdt_month']);
    $cancelled = lifecycleOwner('10 days');
    Subscription::factory()->for($cancelled->account)->create([
        'dodo_product_id' => 'pdt_month',
        'trial_ends_at' => now()->addDay(),
        'cancel_at_next_billing_date' => true,
    ]);
    $later = lifecycleOwner('10 days');
    Subscription::factory()->for($later->account)->create([
        'dodo_product_id' => 'pdt_month',
        'trial_ends_at' => now()->addDays(4),
    ]);

    SendLifecycleEmails::execute();

    Mail::assertNotQueued(TrialEndingMail::class);
});

test('a trial without a card asks the owner to subscribe', function () {
    config(['trypost.self_hosted' => false]);
    $owner = lifecycleOwner('10 days');
    $owner->account->update([
        'plan_id' => Plan::where('slug', Slug::Socials)->firstOrFail()->id,
        'trial_ends_at' => now()->addDay(),
    ]);

    SendLifecycleEmails::execute();

    Mail::assertQueued(TrialEndingMail::class, fn (TrialEndingMail $mail): bool => ! $mail->cardOnFile && $mail->price === '$19 a month');
});

test('an owner who posted before and went quiet for two weeks hears once per quiet spell', function () {
    $owner = lifecycleOwner('60 days');
    $channel = lifecycleChannel($owner);
    $this->travelTo(now()->subDays(20));
    Post::factory()->forAccount($channel)->published()->create(['user_id' => $owner->id]);
    $this->travelBack();

    SendLifecycleEmails::execute();
    $this->travelTo(now()->addDays(2));
    SendLifecycleEmails::execute();

    Mail::assertQueued(StoppedPostingMail::class, 1);

    Post::factory()->forAccount($channel)->published()->create(['user_id' => $owner->id]);
    $this->travelTo(now()->addDays(15));
    SendLifecycleEmails::execute();

    Mail::assertQueued(StoppedPostingMail::class, 2);
});

test('an owner with a post scheduled ahead, or who never posted, is not told they stopped', function () {
    $scheduled = lifecycleOwner('60 days');
    $channel = lifecycleChannel($scheduled);
    $this->travelTo(now()->subDays(20));
    Post::factory()->forAccount($channel)->published()->create(['user_id' => $scheduled->id]);
    Post::factory()->forAccount($channel)->scheduled()->create(['user_id' => $scheduled->id, 'scheduled_at' => now()->addDays(30)]);
    $this->travelBack();
    $neverPosted = lifecycleOwner('60 days');
    lifecycleChannel($neverPosted);

    SendLifecycleEmails::execute();

    Mail::assertNotQueued(StoppedPostingMail::class);
});

test('the command is scheduled and runs', function () {
    lifecycleOwner();

    $this->artisan('lifecycle-emails:send')->expectsOutput('Sent 1 founder email(s).')->assertSuccessful();
});

test('the unsubscribe link asks first, then turns tips off, without signing in', function () {
    $owner = lifecycleOwner();
    $show = URL::signedRoute('lifecycle-emails.unsubscribe.show', ['user' => $owner]);

    $this->get($show)
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('emails/Unsubscribe')->where('unsubscribed', false));
    expect($owner->refresh()->wantsProductTips())->toBeTrue();

    $this->post(URL::signedRoute('lifecycle-emails.unsubscribe.store', ['user' => $owner]))
        ->assertNoContent();

    expect($owner->refresh()->wantsProductTips())->toBeFalse();
});

test('an unsigned or tampered unsubscribe link is refused', function () {
    $owner = lifecycleOwner();

    $this->get(route('lifecycle-emails.unsubscribe.show', ['user' => $owner]))->assertForbidden();
    $this->post(route('lifecycle-emails.unsubscribe.store', ['user' => $owner]))->assertForbidden();

    expect($owner->refresh()->wantsProductTips())->toBeTrue();
});

test('every founder email renders with the unsubscribe link and header', function () {
    $owner = lifecycleOwner();
    $mails = [
        new WelcomeMail($owner),
        new CheckInMail($owner, CheckInStep::ConnectChannel),
        new CheckInMail($owner, CheckInStep::SchedulePost),
        new TrialEndingMail($owner, now()->addDays(2), true, 'Socials', '$19 a month'),
        new TrialEndingMail($owner, now()->addDays(2), false, 'Socials', '$19 a month'),
        new StoppedPostingMail($owner),
    ];

    foreach ($mails as $mail) {
        $html = $mail->render();

        expect($html)->toContain('Unsubscribe from tips')
            ->toContain('Founder, PostSensei')
            ->and($mail->headers()->text)->toHaveKey('List-Unsubscribe-Post');
    }

    expect((new TrialEndingMail($owner, now()->addDays(2), true, 'Socials', '$19 a month'))->render())
        ->toContain('$19 a month')
        ->toContain('cancel anytime');
});
