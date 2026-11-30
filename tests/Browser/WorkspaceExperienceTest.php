<?php

declare(strict_types=1);

use App\Models\InboxMessage;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Support\PostingSchedule;

/**
 * Milestone 8 pages render and work in a real browser: Home, the Queue view, the media library,
 * What works and the Inbox. Their behavior is covered by the feature tests.
 */
function workspaceExperienceUser(): User
{
    $user = User::factory()->create(['name' => 'Mehul Sethia', 'timezone' => 'UTC']);
    $workspace = Workspace::factory()->create(['account_id' => $user->account_id, 'user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    subscribeAccount($user->account);

    return $user->fresh();
}

test('Home opens first and shows the runway, today and the analytics once loaded', function () {
    $user = workspaceExperienceUser();
    $channel = SocialAccount::factory()->linkedin()->create(['workspace_id' => $user->current_workspace_id]);
    Post::factory()->forAccount($channel)->scheduled()->create(['workspace_id' => $user->current_workspace_id, 'user_id' => $user->id, 'scheduled_at' => now()->addHours(2), 'content' => '<p>Open studio this Friday</p>']);
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.home'));
    waitFor($page, '@home-page');
    waitFor($page, '@home-best-times');

    $page->assertSeeIn('@home-runway-total', '1 post scheduled')
        ->assertVisible('@home-all-clear')
        ->assertNoJavaScriptErrors();
});

test('the Queue view lists free slots and opens the composer on one', function () {
    $user = workspaceExperienceUser();
    $schedule = collect(range(0, 6))->reduce(fn (PostingSchedule $carry, int $day): PostingSchedule => $carry->withTime($day, '23:30'), PostingSchedule::empty());
    SocialAccount::factory()->linkedin()->create(['workspace_id' => $user->current_workspace_id, 'timezone' => 'UTC', 'posting_schedule' => $schedule]);
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.posts.queue'));
    waitFor($page, '@publish-queue');
    waitFor($page, '[data-testid^="queue-day-"]:first-of-type [data-testid^="queue-slot-"]');

    $page->click('[data-testid^="queue-day-"]:first-of-type [data-testid^="queue-slot-"]');
    waitForOpen($page, '@post-composer-dialog');
    $page->assertNoJavaScriptErrors();
});

test('the media library starts empty and creates a folder', function () {
    $user = workspaceExperienceUser();
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.create.media.index'));
    waitFor($page, '@media-library-empty');

    $page->click('@media-folder-new')
        ->type('@media-folder-name', 'Events')
        ->click('@media-folder-create');

    waitForText($page, '@media-library-folders', 'Events');
    $page->assertNoJavaScriptErrors();
});

test('What works explains itself before there are numbers', function () {
    $user = workspaceExperienceUser();
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.insights.what-works'));
    waitFor($page, '@what-works-empty');
    $page->assertNoJavaScriptErrors();
});

test('the Inbox opens a message and resolves it', function () {
    $user = workspaceExperienceUser();
    $channel = SocialAccount::factory()->threads()->create(['workspace_id' => $user->current_workspace_id]);
    $message = InboxMessage::factory()->create(['social_account_id' => $channel->id, 'workspace_id' => $user->current_workspace_id, 'text' => 'What scale do you start at?']);
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.inbox.index'));
    waitFor($page, "@inbox-message-{$message->id}");

    $page->click("@inbox-message-{$message->id}");
    waitFor($page, '@inbox-detail');
    $page->assertSeeIn('@inbox-detail-text', 'What scale do you start at?');

    $page->click('@inbox-toggle-resolved');
    waitForText($page, '@inbox-toggle-resolved', 'Reopen');
    $page->assertNoJavaScriptErrors();

    expect($message->fresh()->status->value)->toBe('resolved');

    $page->click('@inbox-tab-resolved');
    waitForCondition($page, "location.search.includes('status=resolved')");
    waitFor($page, "@inbox-message-{$message->id}");

    $page->click('@inbox-tab-open');
    waitFor($page, '@inbox-empty');
    $page->assertNoJavaScriptErrors();
});
