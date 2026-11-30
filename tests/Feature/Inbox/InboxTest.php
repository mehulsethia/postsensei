<?php

declare(strict_types=1);

use App\Actions\Inbox\SyncInbox;
use App\Enums\Inbox\Intent;
use App\Enums\Inbox\Sentiment;
use App\Enums\Inbox\Status;
use App\Enums\Post\PublishStatus;
use App\Jobs\Inbox\SyncInboxForAccount;
use App\Mcp\Servers\TryPostServer;
use App\Mcp\Tools\Inbox\ListInboxMessagesTool;
use App\Mcp\Tools\Inbox\ReplyToInboxMessageTool;
use App\Models\InboxMessage;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Inbox\InboxNetworks;
use App\Services\Social\BlueskyLexicon;
use App\Support\Inbox\Triage;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->owner->id, 'account_id' => $this->owner->account_id]);
    $this->workspace->members()->attach($this->owner->id, membershipPivot('admin'));
    $this->owner->update(['current_workspace_id' => $this->workspace->id]);
});

function inboxThreads(object $test): SocialAccount
{
    return SocialAccount::factory()->threads()->create([
        'workspace_id' => $test->workspace->id,
        'username' => 'me',
        'scopes' => ['threads_basic', 'threads_content_publish', 'threads_manage_insights', 'threads_manage_replies', 'threads_read_replies'],
    ]);
}

test('messages are triaged by their words', function (string $text, Intent $intent, Sentiment $sentiment) {
    expect(Triage::intent($text))->toBe($intent)->and(Triage::sentiment($text))->toBe($sentiment);
})->with([
    ['What scale do you start at?', Intent::Question, Sentiment::Neutral],
    ['Love this, thank you!', Intent::Praise, Sentiment::Positive],
    ['Beautiful, but who can actually afford these?', Intent::Question, Sentiment::Neutral],
    ['This is broken and useless', Intent::Complaint, Sentiment::Negative],
    ['Saw this at the event', Intent::Comment, Sentiment::Neutral],
]);

test('Threads replies to recent posts come in once, linked to the post, without the user own replies', function () {
    $account = inboxThreads($this);
    $post = Post::factory()->forAccount($account)->published()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id, 'content' => '<p>We still build models.</p>']);
    $post->forceFill(['platform_post_id' => 'th-1', 'publish_status' => PublishStatus::Published, 'published_at' => now()->subDay()])->save();
    $api = config('trypost.platforms.threads.graph_api');

    Http::fake(["{$api}/th-1/replies*" => Http::response(['data' => [
        ['id' => 'r-1', 'text' => 'What scale do you start at?', 'username' => 'tom', 'timestamp' => now()->subHour()->toIso8601String(), 'permalink' => 'https://threads.example/r-1'],
        ['id' => 'r-2', 'text' => 'At 1:50.', 'username' => 'me', 'timestamp' => now()->subMinutes(30)->toIso8601String()],
    ]])]);

    expect(SyncInbox::execute($account))->toBe(1)->and(SyncInbox::execute($account))->toBe(0);

    expect(InboxMessage::query()->sole())
        ->remote_id->toBe('r-1')
        ->post_id->toBe($post->id)
        ->post_excerpt->toBe('We still build models.')
        ->intent->toBe(Intent::Question)
        ->status->toBe(Status::Open);
});

test('a Threads reply is created then published under the message', function () {
    $account = inboxThreads($this);
    $message = InboxMessage::factory()->create(['social_account_id' => $account->id, 'workspace_id' => $this->workspace->id, 'remote_id' => 'r-1']);
    $api = config('trypost.platforms.threads.graph_api');

    Http::fake([
        "{$api}/me/threads_publish" => Http::response(['id' => 'reply-9']),
        "{$api}/me/threads" => Http::response(['id' => 'container-1']),
    ]);

    $this->actingAs($this->owner)->post(route('app.inbox.reply', $message), ['text' => 'We start at 1:200.', 'resolve' => true])
        ->assertRedirect()
        ->assertSessionHas('flash.success');

    expect($message->fresh())
        ->reply_text->toBe('We start at 1:200.')
        ->reply_remote_id->toBe('reply-9')
        ->status->toBe(Status::Resolved)
        ->replied_by->toBe($this->owner->id);

    Http::assertSent(fn (HttpClientRequest $request) => $request->url() === "{$api}/me/threads" && $request['reply_to_id'] === 'r-1' && $request['text'] === 'We start at 1:200.');
});

test('Bluesky notifications keep their reply refs, and the reply uses them', function () {
    $account = SocialAccount::factory()->bluesky()->create(['workspace_id' => $this->workspace->id]);
    $root = ['uri' => 'at://did:me/app.bsky.feed.post/root', 'cid' => 'cid-root'];

    Http::fake([
        BlueskyLexicon::xrpc($account->bluesky_service, BlueskyLexicon::LIST_NOTIFICATIONS).'*' => Http::response(['notifications' => [
            ['uri' => 'at://did:them/app.bsky.feed.post/1', 'cid' => 'cid-1', 'reason' => 'reply', 'indexedAt' => now()->subHour()->toIso8601String(), 'author' => ['handle' => 'oscar.bsky.social', 'displayName' => 'Oscar'], 'record' => ['text' => 'Point three should be printed and nailed above every workstation.', 'reply' => ['root' => $root, 'parent' => $root]]],
            ['uri' => 'at://did:them/app.bsky.feed.post/2', 'cid' => 'cid-2', 'reason' => 'like', 'indexedAt' => now()->subHour()->toIso8601String(), 'author' => ['handle' => 'x'], 'record' => []],
        ]]),
        BlueskyLexicon::xrpc($account->bluesky_service, BlueskyLexicon::CREATE_RECORD) => Http::response(['uri' => 'at://did:me/app.bsky.feed.post/reply', 'cid' => 'c']),
    ]);

    expect(SyncInbox::execute($account))->toBe(1);

    $message = InboxMessage::query()->sole();
    expect($message->author_name)->toBe('Oscar')
        ->and(data_get($message->reply_context, 'root'))->toEqual($root);

    $this->actingAs($this->owner)->post(route('app.inbox.reply', $message), ['text' => 'Agreed!'])->assertRedirect();

    Http::assertSent(fn (HttpClientRequest $request) => str_contains($request->url(), BlueskyLexicon::CREATE_RECORD)
        && data_get($request->data(), 'record.reply.root') == $root
        && data_get($request->data(), 'record.reply.parent') == ['uri' => 'at://did:them/app.bsky.feed.post/1', 'cid' => 'cid-1']);
});

test('a channel without the comment scopes, LinkedIn and X stay out of the Inbox', function () {
    $oldThreads = SocialAccount::factory()->threads()->create(['workspace_id' => $this->workspace->id]);
    $linkedin = SocialAccount::factory()->linkedin()->create(['workspace_id' => $this->workspace->id]);
    $x = SocialAccount::factory()->create(['workspace_id' => $this->workspace->id, 'platform' => 'x', 'scopes' => ['tweet.read', 'tweet.write', 'users.read']]);
    Http::fake();

    expect(InboxNetworks::unavailableReason($oldThreads))->toContain('Reconnect')
        ->and(InboxNetworks::unavailableReason($linkedin))->toContain("doesn't let apps read comments")
        ->and(InboxNetworks::unavailableReason($x))->toContain('INBOX_X_ENABLED')
        ->and(SyncInbox::execute($oldThreads))->toBe(0);

    Http::assertNothingSent();

    config(['inbox.x_enabled' => true]);
    expect(InboxNetworks::reads($x))->toBeTrue();
});

test('the Inbox lists open messages, opening one marks it read, and resolving moves it', function () {
    $account = inboxThreads($this);
    $message = InboxMessage::factory()->create(['social_account_id' => $account->id, 'workspace_id' => $this->workspace->id, 'intent' => Intent::Question]);
    InboxMessage::factory()->create(['social_account_id' => $account->id, 'workspace_id' => $this->workspace->id, 'status' => Status::Resolved]);
    InboxMessage::factory()->create();

    $this->actingAs($this->owner)->get(route('app.inbox.index', ['message' => $message->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('inbox/Index')
            ->has('messages.data', 1)
            ->where('selected.id', $message->id)
            ->where('counts.awaiting', 1)
            ->where('canReply', true));

    expect($message->fresh()->read_at)->not->toBeNull();

    $this->actingAs($this->owner)->patch(route('app.inbox.update', $message), ['status' => 'resolved'])->assertRedirect();

    $this->actingAs($this->owner)->get(route('app.inbox.index', ['status' => 'resolved']))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('messages.data', 2));

    $this->actingAs($this->owner)->get(route('app.dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('attention.inbox', 0));
});

test('a member who needs approval reads the Inbox but cannot reply in public', function () {
    $member = User::factory()->create(['account_id' => $this->owner->account_id, 'current_workspace_id' => $this->workspace->id]);
    $this->workspace->members()->attach($member->id, membershipPivot('approval'));
    $message = InboxMessage::factory()->create(['social_account_id' => inboxThreads($this)->id, 'workspace_id' => $this->workspace->id]);
    Http::fake();

    $this->actingAs($member)->get(route('app.inbox.index'))->assertInertia(fn (AssertableInertia $page) => $page->where('canReply', false));
    $this->actingAs($member)->post(route('app.inbox.reply', $message), ['text' => 'Hi'])->assertForbidden();

    Http::assertNothingSent();
});

test("another workspace's message cannot be reached", function () {
    $foreign = InboxMessage::factory()->create();

    $this->actingAs($this->owner)->patch(route('app.inbox.update', $foreign), ['status' => 'resolved'])->assertNotFound();
    $this->actingAs($this->owner)->post(route('app.inbox.reply', $foreign), ['text' => 'Hi'])->assertNotFound();
});

test('check now queues a read for every channel the Inbox can read', function () {
    Queue::fake();
    inboxThreads($this);
    SocialAccount::factory()->linkedin()->create(['workspace_id' => $this->workspace->id]);

    $this->actingAs($this->owner)->post(route('app.inbox.sync'))->assertRedirect();

    Queue::assertPushed(SyncInboxForAccount::class, 1);
});

test('Claude lists messages and replies through MCP', function () {
    $account = inboxThreads($this);
    $message = InboxMessage::factory()->create(['social_account_id' => $account->id, 'workspace_id' => $this->workspace->id, 'remote_id' => 'r-1']);
    $api = config('trypost.platforms.threads.graph_api');
    Http::fake(["{$api}/me/threads_publish" => Http::response(['id' => 'reply-1']), "{$api}/me/threads" => Http::response(['id' => 'c-1'])]);

    TryPostServer::actingAs($this->owner)->tool(ListInboxMessagesTool::class, [])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->has('messages', 1)->where('messages.0.id', $message->id)->etc());

    TryPostServer::actingAs($this->owner)->tool(ReplyToInboxMessageTool::class, ['message_id' => $message->id, 'text' => 'Thanks!', 'resolve' => true])
        ->assertOk();

    expect($message->fresh()->status)->toBe(Status::Resolved);
});
