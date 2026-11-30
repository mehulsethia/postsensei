<?php

declare(strict_types=1);

use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Support\PostingSchedule;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    // A Monday at 06:00 UTC, so the week's slots are predictable.
    $this->travelTo(now('UTC')->next('Monday')->setTime(6, 0));

    $this->owner = User::factory()->create(['timezone' => 'UTC']);
    $this->workspace = Workspace::factory()->create(['user_id' => $this->owner->id, 'account_id' => $this->owner->account_id]);
    $this->workspace->members()->attach($this->owner->id, membershipPivot('admin'));
    $this->owner->update(['current_workspace_id' => $this->workspace->id]);

    $everyDayAtNine = collect(range(0, 6))->reduce(fn (PostingSchedule $schedule, int $day): PostingSchedule => $schedule->withTime($day, '09:00'), PostingSchedule::empty());
    $this->linkedin = SocialAccount::factory()->linkedin()->create(['workspace_id' => $this->workspace->id, 'timezone' => 'UTC', 'posting_schedule' => $everyDayAtNine]);
    $this->threads = SocialAccount::factory()->threads()->create(['workspace_id' => $this->workspace->id, 'timezone' => 'UTC', 'posting_schedule' => $everyDayAtNine]);
});

test('posts made together share a row, and free times of several channels are one slot', function () {
    $group = (string) Str::uuid();
    $at = now()->setTime(9, 0);

    Post::factory()->forAccount($this->linkedin)->scheduled()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id, 'scheduled_at' => $at, 'post_group_id' => $group, 'content' => '<p>Launch day</p>']);
    Post::factory()->forAccount($this->threads)->scheduled()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id, 'scheduled_at' => $at, 'post_group_id' => $group, 'content' => '<p>Launch day</p>']);

    $this->actingAs($this->owner)->get(route('app.posts.queue'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('publish/Queue')
            ->where('days.0.date', now()->toDateString())
            ->has('days.0.rows', 1)
            ->where('days.0.rows.0.kind', 'post')
            ->where('days.0.rows.0.excerpt', 'Launch day')
            ->has('days.0.rows.0.channels', 2)
            ->where('days.1.rows.0.kind', 'slot')
            ->has('days.1.rows.0.channels', 2)
            ->has('days', 14));
});

test('a channel filter narrows the timeline and more days can be shown', function () {
    $this->actingAs($this->owner)->get(route('app.posts.queue', ['channels' => [$this->linkedin->id], 'days' => 28]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('days.0.rows.0.channels', 1)
            ->where('days.0.rows.0.channels.0.id', $this->linkedin->id)
            ->has('days', 28)
            ->where('days_shown', 28));
});

test('another workspace never shows, and too many days are refused', function () {
    $other = SocialAccount::factory()->linkedin()->create();
    Post::factory()->forAccount($other)->scheduled()->create(['scheduled_at' => now()->addDay()]);

    $this->actingAs($this->owner)->get(route('app.posts.queue', ['channels' => [$other->id]]))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('days', 0));

    $this->actingAs($this->owner)->get(route('app.posts.queue', ['days' => 400]))->assertSessionHasErrors('days');
});
