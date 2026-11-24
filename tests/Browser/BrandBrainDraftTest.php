<?php

declare(strict_types=1);

use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;

/**
 * Create > Brand Brain hands a generated draft to the existing composer, unsaved: the
 * Intelligence service is faked, everything after it is the real page and composer.
 */
function brandBrainBrowserUser(): User
{
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create(['account_id' => $user->account_id, 'user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    subscribeAccount($user->account);
    SocialAccount::factory()->linkedin()->create(['workspace_id' => $workspace->id]);

    return $user->fresh();
}

function fakeBrandBrainForBrowser(string $brandId, string $userId): void
{
    $now = now()->toIso8601String();
    $brand = ['id' => $brandId, 'name' => 'Founder voice', 'description' => '', 'status' => 'active', 'created_by' => $userId, 'created_at' => $now, 'updated_at' => $now, 'entry_count' => 1];
    $pillar = ['id' => '0193a4b2-0000-7000-8000-0000000000e1', 'entry_id' => '0193a4b2-0000-7000-8000-0000000000e2', 'version' => 1, 'kind' => 'pillar', 'title' => 'Founder writing', 'body' => '', 'attributes' => [], 'status' => 'active', 'verification' => 'confirmed', 'sensitivity' => 'normal', 'source_type' => 'user_entered', 'source_reference' => null, 'supplied_by' => $userId, 'approved_by' => $userId, 'approved_at' => $now, 'change_reason' => null, 'supersedes_id' => null, 'created_at' => $now];
    $generation = [
        'id' => '0193a4b2-0000-7000-8000-0000000000f1', 'brand_id' => $brandId, 'status' => 'succeeded', 'task' => 'draft.generate', 'task_version' => '1.0.0',
        'prompt_hash' => str_repeat('a', 64), 'output_schema_version' => 'draft-output.v1', 'provider' => 'fixture', 'model' => 'fixture-draft-1',
        'output' => ['content' => "Ninety mornings of writing changed how I build.\n\nAsk me anything.", 'hook' => 'Ninety mornings.', 'call_to_action' => null, 'hashtags' => ['#FounderWriting'], 'used_entry_ids' => [$pillar['id']], 'rationale' => '', 'needs_more_context' => false, 'missing_context' => []],
        'context' => [['entry_version_id' => $pillar['id'], 'entry_id' => $pillar['entry_id'], 'version' => 1, 'kind' => 'pillar', 'title' => 'Founder writing']],
        'context_warnings' => [], 'usage' => ['input_tokens' => 10, 'output_tokens' => 5, 'estimated_cost_micros' => 30, 'actual_cost_micros' => null, 'price_version' => 'fixture-synthetic-2026-11'],
        'attempts' => 1, 'latency_ms' => 3, 'error_code' => null, 'created_at' => $now, 'replayed' => false,
    ];

    Http::fake([
        intelligenceUrl('/v1/generations') => Http::response(['data' => $generation], 201),
        intelligenceUrl('/v1/brands') => Http::response(['data' => [$brand]]),
        intelligenceUrl("/v1/brands/{$brandId}") => Http::response(['data' => [...$brand, 'entries' => [$pillar]]]),
        intelligenceUrl("/v1/brands/{$brandId}/changes") => Http::response(['data' => ['versions' => [$pillar], 'events' => []]]),
        intelligenceUrl("/v1/brands/{$brandId}/generations") => Http::response(['data' => []]),
        intelligenceUrl('/v1/usage') => Http::response(['data' => [
            'period' => ['starts_at' => $now, 'ends_at' => $now],
            'budget' => ['monthly_cost_limit_micros' => 5_000_000, 'monthly_request_limit' => 500, 'per_minute_request_limit' => 10, 'is_default' => true],
            'used' => ['requests' => 0, 'succeeded' => 0, 'failed' => 0, 'input_tokens' => 0, 'output_tokens' => 0, 'estimated_cost_micros' => 0, 'actual_cost_micros' => null],
            'by_model' => [],
        ]]),
    ]);
}

test('a generated draft opens in the existing composer for review, unsaved', function () {
    enableIntelligence();
    $user = brandBrainBrowserUser();
    $brandId = '0193a4b2-0000-7000-8000-000000000001';
    fakeBrandBrainForBrowser($brandId, $user->id);
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.create.brand.index'));
    waitFor($page, '@brand-section-generate');
    $page->click('@brand-section-generate');
    waitFor($page, '@brand-generate-topic');

    $page->select('@brand-generate-pillar', '0193a4b2-0000-7000-8000-0000000000e2')
        ->type('@brand-generate-topic', 'Writing every morning as a founder')
        ->click('@brand-generate-submit');

    waitFor($page, '@brand-generate-draft');
    $page->assertValue('@brand-generate-draft', "Ninety mornings of writing changed how I build.\n\nAsk me anything.")
        ->assertSeeIn('@brand-generation-context', 'Founder writing (v1)');

    $page->clear('@brand-generate-draft')->type('@brand-generate-draft', 'Edited before the composer.');
    $page->click('@brand-generate-open-composer');

    waitForOpen($page, '@post-composer-dialog');
    waitFor($page, '@composer-base-content');
    $page->assertValue('@composer-base-content', 'Edited before the composer.')
        ->assertNoJavaScriptErrors();

    expect($user->currentWorkspace->posts()->count())->toBe(0);

    Http::assertSent(fn (HttpClientRequest $request) => $request->url() === intelligenceUrl('/v1/generations')
        && intelligenceWireBody($request)['pillar_entry_id'] === '0193a4b2-0000-7000-8000-0000000000e2'
        && intelligenceAssertion($request)['wid'] === $user->current_workspace_id);
});

test('the Brand Brain tab is hidden while the service is disabled', function () {
    config(['intelligence.enabled' => false]);
    $this->actingAs(brandBrainBrowserUser());

    $page = visit(route('app.create.ideas.index'));
    waitFor($page, '@create-tab-ideas');

    $page->assertMissing('@create-tab-brand')->assertNoJavaScriptErrors();
});
