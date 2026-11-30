<?php

declare(strict_types=1);

use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->owner = User::factory()->create(['timezone' => 'UTC']);
    $this->workspace = Workspace::factory()->create(['user_id' => $this->owner->id, 'account_id' => $this->owner->account_id]);
    $this->workspace->members()->attach($this->owner->id, membershipPivot('admin'));
    $this->owner->update(['current_workspace_id' => $this->workspace->id]);
    $this->channel = SocialAccount::factory()->linkedin()->create(['workspace_id' => $this->workspace->id]);
});

test('the app opens on Home', function () {
    $this->actingAs($this->owner)->get(route('app.home'))->assertRedirect(route('app.dashboard'));
});

test('Home counts what needs the user and the days ahead', function () {
    $this->travelTo(now('UTC')->startOfDay()->addHours(8));

    Post::factory()->forAccount($this->channel)->scheduled()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id, 'scheduled_at' => now()->addHours(2), 'content' => '<p>Today at ten</p>']);
    Post::factory()->forAccount($this->channel)->scheduled()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id, 'scheduled_at' => now()->addDay()]);
    Post::factory()->forAccount($this->channel)->scheduled()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id, 'scheduled_at' => now()->addDays(5)]);
    Post::factory()->forAccount($this->channel)->pendingApproval()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id, 'scheduled_at' => now()->addDays(3)]);
    Post::factory()->forAccount($this->channel)->failed()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id]);
    SocialAccount::factory()->tokenExpired()->create(['workspace_id' => $this->workspace->id]);
    Post::factory()->scheduled()->create(['scheduled_at' => now()->addDay()]);

    $this->actingAs($this->owner)->get(route('app.dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('home/Index')
            ->where('attention.pending_approvals', 1)
            ->where('attention.failed', 1)
            ->where('attention.reconnect', 1)
            ->where('runway.total', 4)
            ->where('runway.filled', 4)
            ->has('runway.days', 14)
            ->has('upcoming.today', 1)
            ->where('upcoming.today.0.excerpt', 'Today at ten')
            ->has('upcoming.tomorrow', 1)
            ->missing('week')
            ->loadDeferredProps('analytics', fn (AssertableInertia $deferred) => $deferred
                ->has('week')
                ->has('winners')
                ->where('bestTimes.source', 'recommended')
                ->has('bestTimes.slots', 3)));
});

test('a member who needs approval counts only their own pending posts', function () {
    $member = User::factory()->create(['account_id' => $this->owner->account_id, 'current_workspace_id' => $this->workspace->id]);
    $this->workspace->members()->attach($member->id, membershipPivot('approval'));

    Post::factory()->forAccount($this->channel)->pendingApproval()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id, 'scheduled_at' => now()->addDay()]);
    Post::factory()->forAccount($this->channel)->pendingApproval()->create(['workspace_id' => $this->workspace->id, 'user_id' => $member->id, 'scheduled_at' => now()->addDay()]);

    $this->actingAs($member)->get(route('app.dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('attention.pending_approvals', 1));
});

test('Home needs a workspace', function () {
    $loner = User::factory()->create();

    $this->actingAs($loner)->get(route('app.dashboard'))->assertRedirect(route('app.workspaces.create'));
});
