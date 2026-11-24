<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    enableIntelligence();

    $this->owner = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->owner->id, 'account_id' => $this->owner->account_id]);
    $this->workspace->members()->attach($this->owner->id, membershipPivot('admin'));
    $this->owner->update(['current_workspace_id' => $this->workspace->id]);
    $this->brandId = '0193a4b2-0000-7000-8000-000000000001';
});

/** A fake service holding one brand with one entry supplied by the given user. */
function fakeBrandBrainService(string $brandId, string $userId): void
{
    $brand = ['id' => $brandId, 'name' => 'Mehul', 'description' => '', 'status' => 'active', 'created_by' => $userId, 'created_at' => now()->toIso8601String(), 'updated_at' => now()->toIso8601String(), 'entry_count' => 1];
    $entry = ['id' => '0193a4b2-0000-7000-8000-0000000000e1', 'entry_id' => '0193a4b2-0000-7000-8000-0000000000e2', 'version' => 1, 'kind' => 'fact', 'title' => 'Founded Kaizen', 'body' => 'In 2021.', 'attributes' => [], 'status' => 'active', 'verification' => 'confirmed', 'sensitivity' => 'normal', 'source_type' => 'user_entered', 'source_reference' => null, 'supplied_by' => $userId, 'approved_by' => $userId, 'approved_at' => now()->toIso8601String(), 'change_reason' => null, 'supersedes_id' => null, 'created_at' => now()->toIso8601String()];

    Http::fake([
        intelligenceUrl('/v1/brands') => Http::response(['data' => [$brand]]),
        intelligenceUrl("/v1/brands/{$brandId}") => Http::response(['data' => [...$brand, 'entries' => [$entry]]]),
        intelligenceUrl("/v1/brands/{$brandId}/changes") => Http::response(['data' => ['versions' => [$entry], 'events' => []]]),
        intelligenceUrl("/v1/brands/{$brandId}/generations") => Http::response(['data' => []]),
        intelligenceUrl('/v1/usage') => Http::response(['data' => ['period' => [], 'budget' => [], 'used' => [], 'by_model' => []]]),
    ]);
}

test('a member sees the Brand Brain of their current workspace', function () {
    fakeBrandBrainService($this->brandId, $this->owner->id);
    $member = workspaceMember($this->workspace);

    $this->actingAs($member)
        ->get(route('app.create.brand.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('create/BrandBrain')
            ->where('unavailable', false)
            ->where('brand.id', $this->brandId)
            ->where('brand.entries.0.title', 'Founded Kaizen')
            ->where('can.manage', false)
            ->where('can.generate', true)
            ->where("people.{$this->owner->id}", $this->owner->name)
            ->has('options.kinds', 16));

    Http::assertSent(fn (HttpClientRequest $request) => intelligenceAssertion($request)['wid'] === $this->workspace->id
        && intelligenceAssertion($request)['abl'] === ['brand.read']);
});

test('an admin can manage it', function () {
    fakeBrandBrainService($this->brandId, $this->owner->id);

    $this->actingAs($this->owner)
        ->get(route('app.create.brand.index'))
        ->assertInertia(fn (Assert $page) => $page->where('can.manage', true));
});

test('a brand id from another workspace in the query is never requested', function () {
    fakeBrandBrainService($this->brandId, $this->owner->id);
    $foreign = '0193a4b2-0000-7000-8000-00000000dead';

    $this->actingAs($this->owner)
        ->get(route('app.create.brand.index', ['brand' => $foreign]))
        ->assertInertia(fn (Assert $page) => $page->where('brand.id', $this->brandId));

    Http::assertNotSent(fn (HttpClientRequest $request) => str_contains($request->url(), $foreign));
});

test('names are only resolved for people of the same account', function () {
    $stranger = User::factory()->create();
    fakeBrandBrainService($this->brandId, $stranger->id);

    $this->actingAs($this->owner)
        ->get(route('app.create.brand.index'))
        ->assertInertia(fn (Assert $page) => $page->where('people', []));
});

test('someone outside the workspace cannot open it', function () {
    Http::fake();

    $this->actingAs(workspaceOutsider($this->workspace))
        ->get(route('app.create.brand.index'))
        ->assertForbidden();

    Http::assertNothingSent();
});

test('guests are sent to log in', function () {
    $this->get(route('app.create.brand.index'))->assertRedirect(route('login'));
});

test('the page says when the service is down instead of failing', function () {
    Http::fake([intelligenceUrl('/*') => fn () => throw new ConnectionException('Connection refused')]);

    $this->actingAs($this->owner)
        ->get(route('app.create.brand.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('unavailable', true)->where('brand', null));
});

test('every Brand Brain route is gone while the service is disabled', function () {
    config(['intelligence.enabled' => false]);
    Http::fake();

    $this->actingAs($this->owner)->get(route('app.create.brand.index'))->assertNotFound();
    $this->actingAs($this->owner)->post(route('app.create.brand.store'), ['name' => 'x'])->assertNotFound();
    $this->actingAs($this->owner)->postJson(route('app.create.brand.drafts.store', $this->brandId), [])->assertNotFound();

    Http::assertNothingSent();
});

test('the shared flag tells the page whether to show the tab', function () {
    fakeBrandBrainService($this->brandId, $this->owner->id);

    $this->actingAs($this->owner)
        ->get(route('app.create.brand.index'))
        ->assertInertia(fn (Assert $page) => $page->where('brandBrainEnabled', true));
});
