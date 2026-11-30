<?php

declare(strict_types=1);

use App\Actions\Workspace\CreateWorkspace;
use App\Broadcasting\PostChannel;
use App\Broadcasting\WorkspaceChannel;
use App\Enums\Post\PublishStatus;
use App\Enums\Post\Status as PostStatus;
use App\Enums\PostPlatform\ContentType;
use App\Jobs\PublishPost;
use App\Jobs\PublishToSocialPlatform;
use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Social\ConnectionVerifier;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    config(['trypost.local_publish_fixture' => true, 'trypost.self_hosted' => true]);
    Queue::fake();

    $this->owner = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->owner->id, 'account_id' => $this->owner->account_id]);
    $this->workspace->members()->attach($this->owner->id, membershipPivot('admin'));
    $this->owner->update(['current_workspace_id' => $this->workspace->id]);
    $this->requester = workspaceMember($this->workspace, 'approval');
});

test('an approval-requested draft reaches the fixture only after approval and its due time', function () {
    $this->artisan('local:social-fixture', ['workspace' => $this->workspace->id])->assertSuccessful();
    $channel = $this->workspace->socialAccounts()->sole();
    expect(app(ConnectionVerifier::class)->verify($channel))->toBeTrue();

    $this->actingAs($this->requester)
        ->post(route('app.posts.store'), [
            'status' => 'draft',
            'content' => 'Small releases make feedback easier to act on.',
            'destinations' => [['social_account_id' => $channel->id, 'content_type' => ContentType::LinkedInPost->value]],
        ])
        ->assertSessionHasNoErrors();

    $post = $this->workspace->posts()->sole();
    expect($post->status)->toBe(PostStatus::Draft);

    $this->put(route('app.posts.update', $post), [
        'status' => 'draft',
        'content_type' => ContentType::LinkedInPost->value,
        'content' => 'Small releases shorten the distance between a decision and useful feedback.',
    ])->assertSessionHasNoErrors();

    $scheduledAt = now()->addMinutes(2);
    $this->put(route('app.posts.update', $post), [
        'status' => 'scheduled',
        'content_type' => ContentType::LinkedInPost->value,
        'scheduled_at' => $scheduledAt->toIso8601String(),
    ])->assertSessionHasNoErrors();

    expect($post->refresh()->status)->toBe(PostStatus::PendingApproval);
    $this->put(route('app.posts.approve', $post))->assertForbidden();
    $this->artisan('posts:process-scheduled')->assertSuccessful();
    (new PublishPost($post))->handle();
    (new PublishToSocialPlatform($post))->handle();
    Queue::assertNotPushed(PublishPost::class);
    Queue::assertNotPushed(PublishToSocialPlatform::class);
    expect($post->refresh()->status)->toBe(PostStatus::PendingApproval);

    $this->actingAs($this->owner)->put(route('app.posts.approve', $post))->assertSessionHasNoErrors();
    expect($post->refresh()->status)->toBe(PostStatus::Scheduled)
        ->and($post->approved_by)->toBe($this->owner->id);

    $this->travelTo($scheduledAt->addSecond());
    $this->artisan('posts:process-scheduled')->assertSuccessful();
    $dispatch = Queue::pushed(PublishPost::class)->sole();
    $dispatch->handle();
    Queue::assertPushedOn('social-linkedin', PublishToSocialPlatform::class);
    $job = Queue::pushed(PublishToSocialPlatform::class)->sole();
    $job->handle();
    $post->refresh();

    expect($post->status)->toBe(PostStatus::Published)
        ->and($post->publish_status)->toBe(PublishStatus::Published)
        ->and($post->platform_post_id)->toBe("postsensei-local-receipt:{$post->id}")
        ->and($post->platform_url)->toBeNull();
    $publishedAt = $post->published_at->toISOString();

    $dispatch->handle();
    $job->handle();
    Queue::assertPushed(PublishToSocialPlatform::class, 1);
    expect($post->refresh()->status)->toBe(PostStatus::Published)
        ->and($post->published_at->toISOString())->toBe($publishedAt);

    $outsider = User::factory()->create();
    CreateWorkspace::execute($outsider, ['name' => 'Other workspace']);
    $this->actingAs($outsider)->get(route('app.posts.edit', $post))->assertNotFound();
    $this->get(route('app.channels.publish', $channel))->assertNotFound();
    expect(app(PostChannel::class)->join($outsider, $post))->toBeFalse()
        ->and(app(WorkspaceChannel::class)->join($outsider, $this->workspace))->toBeFalse();
    Http::assertNothingSent();
});

test('an approved post edited by a requester returns to approval and rejects stale jobs', function () {
    $this->artisan('local:social-fixture', ['workspace' => $this->workspace->id])->assertSuccessful();
    $channel = $this->workspace->socialAccounts()->sole();
    $this->actingAs($this->requester)->post(route('app.posts.store'), [
        'status' => 'scheduled',
        'scheduled_at' => now()->addMinutes(5)->toIso8601String(),
        'content' => 'Scheduled for approval',
        'destinations' => [['social_account_id' => $channel->id, 'content_type' => ContentType::LinkedInPost->value]],
    ])->assertSessionHasNoErrors();
    $post = $this->workspace->posts()->sole();

    $this->actingAs($this->owner)->put(route('app.posts.approve', $post))->assertSessionHasNoErrors();
    $this->actingAs($this->requester)->put(route('app.posts.update', $post), [
        'status' => 'scheduled',
        'scheduled_at' => now()->addMinutes(5)->toIso8601String(),
        'content' => 'Substantive revision',
        'content_type' => ContentType::LinkedInPost->value,
    ])->assertSessionHasNoErrors();

    (new PublishPost($post))->handle();
    (new PublishToSocialPlatform($post))->handle();

    expect($post->refresh()->status)->toBe(PostStatus::PendingApproval)
        ->and($post->approved_by)->toBeNull()
        ->and($post->platform_post_id)->toBeNull();
    Queue::assertNotPushed(PublishToSocialPlatform::class);
    Http::assertNothingSent();
});

test('the fixture retries a recoverable outage through the inherited publish job', function () {
    $this->artisan('local:social-fixture', ['workspace' => $this->workspace->id, 'outcome' => 'retry'])->assertSuccessful();
    $post = Post::factory()->forAccount($this->workspace->socialAccounts()->sole())->create([
        'status' => PostStatus::Publishing,
    ]);

    (new PublishToSocialPlatform($post))->handle();
    expect($post->refresh()->publish_status)->toBe(PublishStatus::Retrying)
        ->and(data_get($post->error_context, 'processing_retry_count'))->toBe(1)
        ->and($post->platform_post_id)->toBeNull();

    (new PublishToSocialPlatform($post))->handle();
    expect($post->refresh()->publish_status)->toBe(PublishStatus::Retrying);

    $retry = Queue::pushed(PublishToSocialPlatform::class)->sole();
    expect($retry->delay->isFuture())->toBeTrue();
    $this->travel(11)->seconds();
    $retry->handle();

    expect($post->refresh()->status)->toBe(PostStatus::Published)
        ->and($post->platform_post_id)->toBe("postsensei-local-receipt:{$post->id}");
    Http::assertNothingSent();
});

test('an ambiguous delivery waits for a matching receipt and cannot be sent again', function () {
    $this->artisan('local:social-fixture', ['workspace' => $this->workspace->id, 'outcome' => 'unknown'])->assertSuccessful();
    $post = Post::factory()->forAccount($this->workspace->socialAccounts()->sole())->create([
        'status' => PostStatus::Publishing,
    ]);
    $job = new PublishToSocialPlatform($post);
    $job->handle();
    $receipt = "postsensei-local-receipt:{$post->id}";

    expect($post->refresh()->publish_status)->toBe(PublishStatus::PendingReview)
        ->and($post->status)->toBe(PostStatus::Publishing)
        ->and($post->published_at)->toBeNull()
        ->and(Cache::store('database')->get($receipt))->toBe($receipt);

    Cache::store('database')->forget($receipt);
    $job->handle();
    expect(Cache::store('database')->has($receipt))->toBeFalse();
    $this->artisan('local:reconcile-publish', ['post' => $post->id])->assertFailed();
    expect($post->refresh()->publish_status)->toBe(PublishStatus::PendingReview);

    Cache::store('database')->put($receipt, $receipt, now()->addHour());
    $this->artisan('local:reconcile-publish', ['post' => $post->id])->assertSuccessful();
    expect($post->refresh()->status)->toBe(PostStatus::Published)
        ->and($post->platform_post_id)->toBe($receipt);
    $this->artisan('local:reconcile-publish', ['post' => $post->id])->assertFailed();
    Http::assertNothingSent();
});

test('a production worker refuses a fixture even with the local flag set', function () {
    $this->artisan('local:social-fixture', ['workspace' => $this->workspace->id])->assertSuccessful();
    $post = Post::factory()->forAccount($this->workspace->socialAccounts()->sole())->create([
        'status' => PostStatus::Publishing,
    ]);
    $this->app->instance('env', 'production');

    $this->artisan('local:social-fixture', ['workspace' => $this->workspace->id, 'outcome' => 'retry'])->assertFailed();
    $this->artisan('local:reconcile-publish', ['post' => $post->id])->assertFailed();
    (new PublishToSocialPlatform($post))->handle();

    expect($post->refresh()->status)->toBe(PostStatus::Failed)
        ->and($post->platform_post_id)->toBeNull();
    expect($this->workspace->socialAccounts()->count())->toBe(1);
    Http::assertNothingSent();
});

test('a queued job refuses a destination owned by another workspace', function () {
    $this->artisan('local:social-fixture', ['workspace' => $this->workspace->id])->assertSuccessful();
    $other = Workspace::factory()->create();
    $post = Post::factory()->forAccount($this->workspace->socialAccounts()->sole())->create([
        'workspace_id' => $other->id,
        'status' => PostStatus::Publishing,
    ]);

    (new PublishToSocialPlatform($post))->handle();

    expect($post->refresh()->status)->toBe(PostStatus::Failed)
        ->and($post->platform_post_id)->toBeNull();
    Http::assertNothingSent();
});
