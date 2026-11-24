<?php

declare(strict_types=1);

use App\Mcp\Prompts\RepurposePostPrompt;
use App\Mcp\Prompts\WritePostPrompt;
use App\Mcp\Servers\TryPostServer;
use App\Mcp\Tools\BrandBrain\AddBrandEntryTool;
use App\Mcp\Tools\BrandBrain\GetBrandContextTool;
use App\Mcp\Tools\BrandBrain\GetPlatformPlaybookTool;
use App\Mcp\Tools\BrandBrain\ListBrandsTool;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\Fluent\AssertableJson;

beforeEach(function () {
    enableIntelligence();

    $this->owner = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->owner->id]);
    $this->workspace->members()->attach($this->owner->id, membershipPivot('admin'));
    $this->owner->update(['current_workspace_id' => $this->workspace->id]);

    $this->member = User::factory()->create(['account_id' => $this->owner->account_id, 'current_workspace_id' => $this->workspace->id]);
    $this->workspace->members()->attach($this->member->id, membershipPivot('member'));

    $this->brandId = '0193a4b2-0000-7000-8000-000000000001';
    $this->brand = ['id' => $this->brandId, 'name' => 'Mehul', 'description' => '', 'status' => 'active', 'entry_count' => 3];
    $this->context = [
        'brand' => ['id' => $this->brandId, 'name' => 'Mehul', 'description' => ''],
        'identity' => [['ref' => 'v1', 'kind' => 'identity', 'title' => 'Who', 'body' => 'Founder.']],
        'voice' => [], 'use_terms' => [], 'avoid_terms' => ['synergy'], 'exclusions' => [], 'corrections' => [],
        'pillar' => null, 'pillars' => [], 'knowledge' => [], 'samples' => [], 'references' => [], 'warnings' => [],
    ];
});

test('list brands returns the workspace brands', function () {
    Http::fake([intelligenceUrl('/v1/brands') => Http::response(['data' => [$this->brand]])]);

    TryPostServer::actingAs($this->member)->tool(ListBrandsTool::class, [])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->has('brands', 1, fn (AssertableJson $brand) => $brand
            ->where('id', $this->brandId)->where('active_entries', 3)->etc()));
});

test('brand context picks the only active brand and adds the playbook', function () {
    Http::fake([
        intelligenceUrl('/v1/brands') => Http::response(['data' => [$this->brand]]),
        intelligenceUrl("/v1/brands/{$this->brandId}/context") => Http::response(['data' => $this->context]),
    ]);

    TryPostServer::actingAs($this->member)->tool(GetBrandContextTool::class, ['topic' => 'Hiring', 'platform' => 'linkedin'])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('context.avoid_terms', ['synergy'])
            ->where('playbook.platform', 'linkedin')
            ->where('playbook.max_length', 3000)
            ->where('playbook.guide', fn (string $guide): bool => str_contains($guide, 'LinkedIn playbook'))
            ->etc());

    Http::assertSent(fn (HttpClientRequest $request) => $request->url() === intelligenceUrl("/v1/brands/{$this->brandId}/context")
        && data_get(intelligenceWireBody($request), 'platform') === 'linkedin'
        && data_get(intelligenceWireBody($request), 'topic') === 'Hiring'
        && data_get(intelligenceAssertion($request), 'abl') === ['context.export']);
});

test('brand context for X ranks samples as generic', function () {
    Http::fake([intelligenceUrl("/v1/brands/{$this->brandId}/context") => Http::response(['data' => $this->context])]);

    TryPostServer::actingAs($this->member)->tool(GetBrandContextTool::class, ['brand_id' => $this->brandId, 'platform' => 'x'])->assertOk();

    Http::assertSent(fn (HttpClientRequest $request) => data_get(intelligenceWireBody($request), 'platform') === 'generic');
});

test('brand context asks for a brand when the workspace has several', function () {
    Http::fake([intelligenceUrl('/v1/brands') => Http::response(['data' => [$this->brand, [...$this->brand, 'id' => '0193a4b2-0000-7000-8000-000000000009']]])]);

    TryPostServer::actingAs($this->member)->tool(GetBrandContextTool::class, ['topic' => 'Hiring'])
        ->assertHasErrors(['list-brands-tool']);
});

test('brand context reports a missing service in words the user can act on', function () {
    Http::fake([intelligenceUrl('/*') => Http::failedConnection()]);

    TryPostServer::actingAs($this->member)->tool(GetBrandContextTool::class, ['brand_id' => $this->brandId])
        ->assertHasErrors(['./dev start']);
});

test('add brand entry saves facts unverified and marks the source', function () {
    Http::fake([intelligenceUrl("/v1/brands/{$this->brandId}/entries") => Http::response(['data' => [
        'entry_id' => 'e1', 'version' => 1, 'kind' => 'story', 'title' => 'First hire', 'verification' => 'unverified', 'sensitivity' => 'normal',
    ]], 201)]);

    TryPostServer::actingAs($this->owner)->tool(AddBrandEntryTool::class, [
        'brand_id' => $this->brandId,
        'kind' => 'story',
        'title' => 'First hire',
        'body' => 'It took 40 interviews.',
    ])->assertOk()->assertStructuredContent(fn (AssertableJson $json) => $json->where('needs_confirmation', true)->etc());

    Http::assertSent(fn (HttpClientRequest $request) => data_get(intelligenceWireBody($request), 'verification') === 'unverified'
        && data_get(intelligenceWireBody($request), 'sensitivity') === 'normal'
        && data_get(intelligenceWireBody($request), 'source_reference') === 'Added from an AI conversation (MCP).');
});

test('add brand entry keeps a voice rule confirmed and honours private', function () {
    Http::fake([intelligenceUrl("/v1/brands/{$this->brandId}/entries") => Http::response(['data' => ['entry_id' => 'e1']], 201)]);

    TryPostServer::actingAs($this->owner)->tool(AddBrandEntryTool::class, [
        'brand_id' => $this->brandId,
        'kind' => 'voice',
        'title' => 'No em dashes',
        'private' => true,
    ])->assertOk();

    Http::assertSent(fn (HttpClientRequest $request) => data_get(intelligenceWireBody($request), 'verification') === 'confirmed'
        && data_get(intelligenceWireBody($request), 'sensitivity') === 'private');
});

test('only a workspace admin may add brand entries', function () {
    Http::fake();

    TryPostServer::actingAs($this->member)->tool(AddBrandEntryTool::class, ['brand_id' => $this->brandId, 'kind' => 'voice', 'title' => 'x'])
        ->assertHasErrors();

    Http::assertNothingSent();
});

test('playbooks state each network limit', function (string $platform, int $limit) {
    TryPostServer::actingAs($this->member)->tool(GetPlatformPlaybookTool::class, ['platform' => $platform])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->where('max_length', $limit)
            ->where('guide', fn (string $guide): bool => str_contains($guide, (string) $limit))->etc());
})->with([['linkedin', 3000], ['threads', 500], ['x', 280]]);

test('playbook refuses a network without one', function () {
    TryPostServer::actingAs($this->member)->tool(GetPlatformPlaybookTool::class, ['platform' => 'tiktok'])->assertHasErrors();
});

test('the write post prompt walks through context, approval and a draft', function () {
    TryPostServer::actingAs($this->member)->prompt(WritePostPrompt::class, ['topic' => "Hiring & firing: what I'd change", 'platform' => 'threads'])
        ->assertOk()
        ->assertSee(["Hiring & firing: what I'd change", 'get-brand-context-tool', 'platform "threads"', 'create-post-tool']);
});

test('the repurpose prompt reads comma-separated targets', function () {
    TryPostServer::actingAs($this->member)->prompt(RepurposePostPrompt::class, ['post_id' => $this->brandId, 'targets' => 'threads, X'])
        ->assertOk()
        ->assertSee('Threads and X');

    TryPostServer::actingAs($this->member)->prompt(RepurposePostPrompt::class, ['post_id' => $this->brandId, 'targets' => 'tiktok'])
        ->assertHasErrors();
});

test('brand brain tools and prompts disappear when the Brand Brain is off', function () {
    config(['intelligence.enabled' => false]);

    expect(app(ListBrandsTool::class)->eligibleForRegistration())->toBeFalse()
        ->and(app(GetBrandContextTool::class)->eligibleForRegistration())->toBeFalse()
        ->and(app(AddBrandEntryTool::class)->eligibleForRegistration())->toBeFalse()
        ->and(app(WritePostPrompt::class)->eligibleForRegistration())->toBeFalse()
        ->and(app(GetPlatformPlaybookTool::class)->eligibleForRegistration())->toBeTrue();
});
