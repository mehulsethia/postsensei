<?php

declare(strict_types=1);

use App\Ai\Agents\PostWritingAssistant;
use App\Enums\Ai\AiKeyStatus;
use App\Enums\Ai\AiProvider;
use App\Mail\AiKeyProblemMail;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceAiKey;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Laravel\Ai\Prompts\AgentPrompt;

beforeEach(function () {
    config([
        'ai.workspace_keys.required' => true,
        'ai.workspace_keys.providers.anthropic.api_url' => 'https://anthropic.test/v1',
        'ai.workspace_keys.providers.openai.api_url' => 'https://openai.test/v1',
        'ai.workspace_keys.providers.openai.compatible_url' => 'https://openai.test/v1',
    ]);

    $this->admin = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->admin->id, 'account_id' => $this->admin->account_id]);
    $this->workspace->members()->attach($this->admin->id, membershipPivot('admin'));
    $this->admin->update(['current_workspace_id' => $this->workspace->id]);
});

/**
 * A successful Anthropic Messages API answer.
 *
 * @return array<string, mixed>
 */
function anthropicMessage(string $text): array
{
    return [
        'id' => 'msg_1',
        'type' => 'message',
        'role' => 'assistant',
        'model' => 'claude-sonnet-5-5',
        'content' => [['type' => 'text', 'text' => $text]],
        'stop_reason' => 'end_turn',
        'usage' => ['input_tokens' => 10, 'output_tokens' => 3],
    ];
}

function assistRequest(): array
{
    return ['mode' => 'generate', 'prompt' => 'A post about our launch'];
}

test('settings show each provider and never send a key back', function () {
    WorkspaceAiKey::factory()->for($this->workspace)->create(['api_key' => 'sk-secret-value-1234']);

    $this->actingAs($this->admin)
        ->get(route('app.ai-keys.index'))
        ->assertOk()
        ->assertDontSee('sk-secret-value-1234')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/workspace/AiKeys')
            ->has('providers', 4)
            ->where('canManage', true)
            ->where('keysRequired', true)
            ->where('keys.0.key_hint', '1234')
            ->missing('keys.0.api_key'));
});

test('a member sees the page but cannot change keys', function () {
    $member = workspaceMember($this->workspace, 'member');

    $this->actingAs($member)
        ->get(route('app.ai-keys.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('canManage', false));

    $this->actingAs($member)
        ->post(route('app.ai-keys.store'), ['provider' => 'openai', 'api_key' => 'sk-test-0123456789'])
        ->assertForbidden();

    Http::assertNothingSent();
});

test('a key is checked with its provider, stored encrypted and put in use', function () {
    Http::fake(['anthropic.test/v1/models*' => Http::response(['data' => [['id' => 'claude-haiku-5-5'], ['id' => 'claude-sonnet-5-5']]])]);

    $this->actingAs($this->admin)
        ->post(route('app.ai-keys.store'), ['provider' => 'anthropic', 'api_key' => '  sk-ant-test-0123456789  '])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('flash.success');

    $key = $this->workspace->activeAiKey()->first();

    expect($key->provider)->toBe(AiProvider::Anthropic)
        ->and($key->api_key)->toBe('sk-ant-test-0123456789')
        ->and($key->model)->toBe('claude-sonnet-5-5')
        ->and($key->available_models)->toBe(['claude-haiku-5-5', 'claude-sonnet-5-5'])
        ->and($key->key_hint)->toBe('6789')
        ->and(DB::table('workspace_ai_keys')->value('api_key'))->not->toContain('sk-ant-test');

    Http::assertSent(fn (HttpClientRequest $request): bool => $request->hasHeader('x-api-key', 'sk-ant-test-0123456789'));
});

test('a key the provider refuses is never saved', function () {
    Http::fake(['openai.test/v1/models' => Http::response(['error' => ['code' => 'invalid_api_key', 'message' => 'Incorrect API key provided']], 401)]);

    $this->actingAs($this->admin)
        ->from(route('app.ai-keys.index'))
        ->post(route('app.ai-keys.store'), ['provider' => 'openai', 'api_key' => 'sk-wrong-0123456789'])
        ->assertRedirect(route('app.ai-keys.index'))
        ->assertSessionHasErrors(['api_key' => 'OpenAI refused this key. Check you copied all of it, then try again.']);

    expect(WorkspaceAiKey::query()->count())->toBe(0);
});

test('only a model the key can use is accepted', function () {
    $key = WorkspaceAiKey::factory()->for($this->workspace)->create();

    $this->actingAs($this->admin)
        ->patch(route('app.ai-keys.update', $key), ['model' => 'gpt-5-mini'])
        ->assertSessionHasNoErrors();
    expect($key->fresh()->model)->toBe('gpt-5-mini');

    $this->actingAs($this->admin)
        ->patch(route('app.ai-keys.update', $key), ['model' => 'not-a-model'])
        ->assertSessionHasErrors('model');
});

test('putting a key in use takes the other one out of use', function () {
    $openAi = WorkspaceAiKey::factory()->for($this->workspace)->create();
    $anthropic = WorkspaceAiKey::factory()->for($this->workspace)->inactive()->provider(AiProvider::Anthropic, 'claude-sonnet-5-5')->create();

    $this->actingAs($this->admin)->patch(route('app.ai-keys.update', $anthropic), ['is_active' => true]);

    expect($anthropic->fresh()->is_active)->toBeTrue()
        ->and($openAi->fresh()->is_active)->toBeFalse();
});

test('removing the key in use hands over to another working key', function () {
    $openAi = WorkspaceAiKey::factory()->for($this->workspace)->create();
    $anthropic = WorkspaceAiKey::factory()->for($this->workspace)->inactive()->provider(AiProvider::Anthropic, 'claude-sonnet-5-5')->create();

    $this->actingAs($this->admin)->delete(route('app.ai-keys.destroy', $openAi))->assertSessionHas('flash.success');

    expect(WorkspaceAiKey::query()->find($openAi->id))->toBeNull()
        ->and($anthropic->fresh()->is_active)->toBeTrue();
});

test('another workspace\'s key cannot be changed or removed', function () {
    $other = WorkspaceAiKey::factory()->create();

    $this->actingAs($this->admin)->delete(route('app.ai-keys.destroy', $other))->assertNotFound();
    $this->actingAs($this->admin)->patch(route('app.ai-keys.update', $other), ['is_active' => true])->assertNotFound();
});

test('without a key in-app AI asks for one and never calls a provider', function () {
    PostWritingAssistant::fake(['should not run']);

    $this->actingAs($this->admin)
        ->postJson(route('app.posts.ai.assist'), assistRequest())
        ->assertUnprocessable()
        ->assertJsonPath('ai_key_problem', 'missing')
        ->assertJsonPath('message', 'You haven\'t added an AI key yet');

    PostWritingAssistant::assertNeverPrompted();
});

test('a self-hosted install without a key keeps using its own providers', function () {
    config(['ai.workspace_keys.required' => false]);
    PostWritingAssistant::fake(['From the app keys']);

    $this->actingAs($this->admin)
        ->postJson(route('app.posts.ai.assist'), assistRequest())
        ->assertOk()
        ->assertJsonPath('content', 'From the app keys');

    PostWritingAssistant::assertPrompted(fn (AgentPrompt $prompt): bool => ! str_starts_with($prompt->provider->name(), 'workspace-key-'));
});

test('in-app AI runs on the workspace key and records its use', function () {
    $key = WorkspaceAiKey::factory()->for($this->workspace)->provider(AiProvider::Anthropic, 'claude-sonnet-5-5')->create(['api_key' => 'sk-ant-workspace-0001']);
    Http::fake(['anthropic.test/v1/messages' => Http::response(anthropicMessage('Written on your key.'))]);

    $this->actingAs($this->admin)
        ->postJson(route('app.posts.ai.assist'), assistRequest())
        ->assertOk()
        ->assertJsonPath('content', 'Written on your key.');

    Http::assertSent(fn (HttpClientRequest $request): bool => $request->url() === 'https://anthropic.test/v1/messages'
        && $request->hasHeader('x-api-key', 'sk-ant-workspace-0001')
        && $request['model'] === 'claude-sonnet-5-5');

    expect($key->fresh()->last_used_at)->not->toBeNull();
});

test('a refused key is recorded, admins are emailed once, and later calls stop', function () {
    Mail::fake();
    $key = WorkspaceAiKey::factory()->for($this->workspace)->provider(AiProvider::Anthropic, 'claude-sonnet-5-5')->create();
    Http::fake(['anthropic.test/*' => Http::response(['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key']], 401)]);

    $this->actingAs($this->admin)
        ->postJson(route('app.posts.ai.assist'), assistRequest())
        ->assertUnprocessable()
        ->assertJsonPath('ai_key_problem', 'rejected')
        ->assertJsonPath('ai_provider', 'Anthropic');

    expect($key->fresh()->status)->toBe(AiKeyStatus::Rejected);
    Mail::assertQueued(AiKeyProblemMail::class, 1);
    Mail::assertQueued(AiKeyProblemMail::class, fn (AiKeyProblemMail $mail): bool => $mail->hasTo($this->admin->email));

    $this->actingAs($this->admin)
        ->postJson(route('app.posts.ai.assist'), assistRequest())
        ->assertJsonPath('ai_key_problem', 'rejected');

    Http::assertSentCount(1);
    Mail::assertQueued(AiKeyProblemMail::class, 1);
});

test('a spent balance is told apart from a rate limit', function () {
    Mail::fake();
    $key = WorkspaceAiKey::factory()->for($this->workspace)->provider(AiProvider::Anthropic, 'claude-sonnet-5-5')->create();

    Http::fake(['anthropic.test/*' => Http::sequence()
        ->push(['type' => 'error', 'error' => ['type' => 'rate_limit_error', 'message' => 'Number of requests has exceeded your rate limit']], 429)
        ->push(['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => 'Your credit balance is too low to access the Anthropic API.']], 400)]);
    $this->actingAs($this->admin)
        ->postJson(route('app.posts.ai.assist'), assistRequest())
        ->assertTooManyRequests()
        ->assertJsonPath('ai_key_problem', 'rate_limited');
    expect($key->fresh()->status)->toBe(AiKeyStatus::Working);

    $this->actingAs($this->admin)
        ->postJson(route('app.posts.ai.assist'), assistRequest())
        ->assertJsonPath('ai_key_problem', 'out_of_credits');
    expect($key->fresh()->status)->toBe(AiKeyStatus::OutOfCredits);
    Mail::assertQueued(AiKeyProblemMail::class, 1);
});

test('a key out of credits works again once topped up', function () {
    $key = WorkspaceAiKey::factory()->for($this->workspace)->provider(AiProvider::Anthropic, 'claude-sonnet-5-5')->status(AiKeyStatus::OutOfCredits)->create();
    Http::fake(['anthropic.test/v1/messages' => Http::response(anthropicMessage('Back again.'))]);

    $this->actingAs($this->admin)
        ->postJson(route('app.posts.ai.assist'), assistRequest())
        ->assertOk();

    expect($key->fresh()->status)->toBe(AiKeyStatus::Working);
});

test('Brand Brain drafts send the workspace key to the Intelligence service', function () {
    enableIntelligence();
    WorkspaceAiKey::factory()->for($this->workspace)->create(['api_key' => 'sk-test-workspace-0002', 'model' => 'gpt-6-luna']);
    Http::fake([intelligenceUrl('/v1/generations') => Http::response(['data' => ['id' => 'run-1', 'status' => 'succeeded']], 201)]);

    app(IntelligenceClient::class)->generateDraft($this->admin, $this->workspace, 'brand-1', ['request_key' => 'key-1']);

    Http::assertSent(function (HttpClientRequest $request): bool {
        $credential = json_decode(base64_decode($request->header(IntelligenceClient::CREDENTIAL_HEADER)[0] ?? ''), true);

        return $credential === [
            'provider' => 'openai',
            'base_url' => 'https://openai.test/v1',
            'api_key' => 'sk-test-workspace-0002',
            'model' => 'gpt-6-luna',
        ];
    });
});

test('a draft the provider refused marks the workspace key', function () {
    enableIntelligence();
    Mail::fake();
    $key = WorkspaceAiKey::factory()->for($this->workspace)->create();
    Http::fake([intelligenceUrl('/v1/generations') => Http::response([
        'error' => ['code' => 'generation_failed', 'message' => 'The draft could not be generated.', 'details' => ['generation_id' => 'run-1', 'reason' => 'provider_key_rejected']],
    ], 502)]);

    $this->actingAs($this->admin)
        ->postJson(route('app.create.brand.drafts.store', '0193a4b2-0000-7000-8000-000000000001'), [
            'request_key' => '0193a4b2-0000-7000-8000-0000000000aa',
            'objective' => 'educate',
            'pillar_entry_id' => null,
            'topic' => 'Writing consistently',
            'instructions' => '',
            'platform' => 'linkedin',
            'length' => 'medium',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('ai_key_problem', 'rejected');

    expect($key->fresh()->status)->toBe(AiKeyStatus::Rejected);
    Mail::assertQueued(AiKeyProblemMail::class);
});

test('the key problem email renders in the admin\'s language', function () {
    $key = WorkspaceAiKey::factory()->for($this->workspace)->status(AiKeyStatus::Rejected)->create();

    $html = (new AiKeyProblemMail($key->fresh()))->render();

    expect($html)->toContain('OpenAI refused your AI key')
        ->toContain('••••'.$key->key_hint)
        ->toContain(route('app.ai-keys.index'));
});
