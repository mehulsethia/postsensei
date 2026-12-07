<?php

declare(strict_types=1);

use App\Enums\User\Locale;
use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Access\Response as AuthResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    enableIntelligence();

    $this->admin = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->admin->id, 'account_id' => $this->admin->account_id]);
    $this->workspace->members()->attach($this->admin->id, membershipPivot('admin'));
    $this->admin->update(['current_workspace_id' => $this->workspace->id]);
    $this->brandId = '0193a4b2-0000-7000-8000-000000000001';
    $this->request = [
        'request_key' => '0193a4b2-0000-7000-8000-0000000000aa',
        'objective' => 'educate',
        'pillar_entry_id' => null,
        'topic' => 'Writing consistently as a founder',
        'instructions' => '',
        'platform' => 'linkedin',
        'length' => 'medium',
    ];
    $this->generation = [
        'id' => '0193a4b2-0000-7000-8000-0000000000f1',
        'status' => 'succeeded',
        'output' => ['content' => 'A grounded draft.', 'hook' => 'Hook.', 'call_to_action' => null, 'hashtags' => [], 'used_entry_ids' => [], 'rationale' => '', 'needs_more_context' => false, 'missing_context' => []],
        'context' => [],
        'replayed' => false,
    ];
});

test('any member generates a draft and gets text back, nothing is saved or published', function (string $access) {
    Http::fake([intelligenceUrl('/v1/generations') => Http::response(['data' => $this->generation], 201)]);
    $user = workspaceMember($this->workspace, $access);
    $postsBefore = Post::query()->count();

    $this->actingAs($user)
        ->postJson(route('app.create.brand.drafts.store', $this->brandId), $this->request)
        ->assertOk()
        ->assertJsonPath('generation.output.content', 'A grounded draft.');

    expect(Post::query()->count())->toBe($postsBefore);

    Http::assertSent(function (HttpClientRequest $request) use ($user) {
        $claims = intelligenceAssertion($request);

        return $claims['abl'] === ['draft.generate']
            && $claims['sub'] === $user->id
            && $claims['wid'] === $this->workspace->id
            && intelligenceWireBody($request)['brand_id'] === $this->brandId
            && intelligenceWireBody($request)['idempotency_key'] === $this->request['request_key'];
    });
})->with(['admin', 'member', 'approval']);

test('someone outside the workspace cannot generate', function () {
    Http::fake();

    $this->actingAs(workspaceOutsider($this->workspace))
        ->postJson(route('app.create.brand.drafts.store', $this->brandId), $this->request)
        ->assertForbidden();

    Http::assertNothingSent();
});

test('the request is validated before it reaches the service', function () {
    Http::fake();

    $this->actingAs($this->admin)
        ->postJson(route('app.create.brand.drafts.store', $this->brandId), [...$this->request, 'topic' => 'x', 'objective' => 'publish_now', 'request_key' => 'bad key!'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['topic', 'objective', 'request_key']);

    Http::assertNothingSent();
});

test('an account without app access cannot generate', function () {
    Http::fake();
    Gate::before(fn (User $user, string $ability): ?AuthResponse => $ability === 'useAi' ? AuthResponse::deny('Subscribe to use AI.') : null);

    $this->actingAs($this->admin)
        ->postJson(route('app.create.brand.drafts.store', $this->brandId), $this->request)
        ->assertPaymentRequired()
        ->assertJsonPath('message', 'Subscribe to use AI.');

    Http::assertNothingSent();
});

test('budget and rate limits from the service reach the page with their status, in the user\'s language', function (string $code, int $status, string $message) {
    Http::fake([intelligenceUrl('/*') => Http::response(['error' => ['code' => $code, 'message' => 'Limit reached.', 'request_id' => 'r']], $status)]);

    $this->actingAs($this->admin)
        ->postJson(route('app.create.brand.drafts.store', $this->brandId), $this->request)
        ->assertStatus($status)
        ->assertJsonPath('code', $code)
        ->assertJsonPath('message', $message);
})->with([
    'budget' => ['budget_exceeded', 402, 'This workspace reached its monthly AI budget.'],
    'rate' => ['rate_limited', 429, 'Too many drafts in the last minute. Wait a moment and try again.'],
    'idempotency' => ['idempotency_conflict', 409, 'Limit reached.'],
    'failed draft' => ['generation_failed', 502, "Couldn't generate this. Try again, or adjust what you asked for."],
]);

test('a service error people meet is shown in the user\'s language', function () {
    $this->admin->forceFill(['locale' => Locale::German])->save();
    Http::fake([intelligenceUrl('/*') => Http::response(['error' => ['code' => 'budget_exceeded', 'message' => 'Limit reached.', 'request_id' => 'r']], 402)]);

    $this->actingAs($this->admin)
        ->postJson(route('app.create.brand.drafts.store', $this->brandId), $this->request)
        ->assertJsonPath('message', 'Dieser Workspace hat sein monatliches KI-Budget erreicht.');
});

test('a service outage answers 503 with a way to fix it', function () {
    Http::fake([intelligenceUrl('/*') => fn () => throw new ConnectionException('Connection refused')]);

    $this->actingAs($this->admin)
        ->postJson(route('app.create.brand.drafts.store', $this->brandId), $this->request)
        ->assertServiceUnavailable()
        ->assertJsonPath('code', 'unavailable')
        ->assertJsonPath('message', "The Brand Brain service isn't running. Start it with ./dev start and try again.");
});

test('Laravel throttles bursts before they reach the service', function () {
    Http::fake([intelligenceUrl('/*') => Http::response(['data' => $this->generation], 201)]);

    foreach (range(1, 20) as $attempt) {
        $this->actingAs($this->admin)->postJson(route('app.create.brand.drafts.store', $this->brandId), [...$this->request, 'request_key' => "key-{$attempt}-abcdef"])->assertOk();
    }

    $this->actingAs($this->admin)
        ->postJson(route('app.create.brand.drafts.store', $this->brandId), [...$this->request, 'request_key' => 'key-21-abcdef'])
        ->assertTooManyRequests();
});
