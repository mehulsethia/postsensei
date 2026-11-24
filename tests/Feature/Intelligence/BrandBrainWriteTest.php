<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    enableIntelligence();

    $this->admin = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->admin->id, 'account_id' => $this->admin->account_id]);
    $this->workspace->members()->attach($this->admin->id, membershipPivot('admin'));
    $this->admin->update(['current_workspace_id' => $this->workspace->id]);
    $this->brandId = '0193a4b2-0000-7000-8000-000000000001';
    $this->entryId = '0193a4b2-0000-7000-8000-000000000003';
    $this->entry = [
        'kind' => 'fact',
        'title' => 'Founded Kaizen Ventures',
        'body' => 'I founded Kaizen Ventures in 2021.',
        'verification' => 'confirmed',
        'sensitivity' => 'normal',
    ];
});

test('an admin creates a brand in the current workspace and lands on it', function () {
    Http::fake([intelligenceUrl('/v1/brands') => Http::response(['data' => ['id' => $this->brandId]], 201)]);
    $other = Workspace::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('app.create.brand.store'), ['name' => 'Mehul', 'workspace_id' => $other->id])
        ->assertRedirect(route('app.create.brand.index', ['brand' => $this->brandId]))
        ->assertSessionHas('flash.success');

    Http::assertSent(fn (HttpClientRequest $request) => intelligenceAssertion($request)['wid'] === $this->workspace->id
        && ! array_key_exists('workspace_id', intelligenceWireBody($request)));
});

test('an admin adds an entry', function () {
    Http::fake([intelligenceUrl('/*') => Http::response(['data' => ['id' => 'v1']], 201)]);

    $this->actingAs($this->admin)
        ->post(route('app.create.brand.entries.store', $this->brandId), $this->entry)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('flash.success', 'Entry added.');

    Http::assertSent(fn (HttpClientRequest $request) => $request->url() === intelligenceUrl("/v1/brands/{$this->brandId}/entries")
        && intelligenceAssertion($request)['abl'] === ['brand.write']);
});

test('an admin revises and archives an entry', function () {
    Http::fake([intelligenceUrl('/*') => Http::response(['data' => ['status' => 'archived']])]);

    $this->actingAs($this->admin)
        ->post(route('app.create.brand.entries.update', [$this->brandId, $this->entryId]), [...$this->entry, 'expected_version' => 1])
        ->assertSessionHas('flash.success', 'Entry saved as a new version.');

    $this->actingAs($this->admin)
        ->post(route('app.create.brand.entries.status', [$this->brandId, $this->entryId]), ['status' => 'archived', 'expected_version' => 2])
        ->assertSessionHas('flash.success', 'Entry archived. Drafts no longer use it.');
});

test('members and outsiders cannot change the Brand Brain', function (string $access) {
    Http::fake();
    $user = match ($access) {
        'member' => workspaceMember($this->workspace),
        'approval' => workspaceMember($this->workspace, 'approval'),
        'outsider' => workspaceOutsider($this->workspace),
    };

    $this->actingAs($user)->post(route('app.create.brand.store'), ['name' => 'Mine'])->assertForbidden();
    $this->actingAs($user)->patch(route('app.create.brand.update', $this->brandId), ['name' => 'Mine'])->assertForbidden();
    $this->actingAs($user)->post(route('app.create.brand.entries.store', $this->brandId), $this->entry)->assertForbidden();
    $this->actingAs($user)->post(route('app.create.brand.entries.update', [$this->brandId, $this->entryId]), [...$this->entry, 'expected_version' => 1])->assertForbidden();
    $this->actingAs($user)->post(route('app.create.brand.entries.status', [$this->brandId, $this->entryId]), ['status' => 'archived', 'expected_version' => 1])->assertForbidden();
    $this->actingAs($user)->put(route('app.create.brand.budget.update'), ['monthly_cost_limit_usd' => 1, 'monthly_request_limit' => 1, 'per_minute_request_limit' => 1])->assertForbidden();

    Http::assertNothingSent();
})->with(['member', 'approval', 'outsider']);

test('Laravel validates entries before calling the service', function () {
    Http::fake();

    $this->actingAs($this->admin)
        ->post(route('app.create.brand.entries.store', $this->brandId), ['kind' => 'lexicon_avoid', 'title' => '', 'verification' => 'maybe', 'sensitivity' => 'normal', 'source_url' => 'javascript:alert(1)'])
        ->assertSessionHasErrors(['title', 'terms', 'verification', 'source_url']);

    Http::assertNothingSent();
});

test('a correction must say what it fixes', function () {
    Http::fake();

    $this->actingAs($this->admin)
        ->post(route('app.create.brand.entries.update', [$this->brandId, $this->entryId]), [...$this->entry, 'expected_version' => 1, 'is_correction' => true])
        ->assertSessionHasErrors(['change_reason' => 'Say what the correction fixes.']);
});

test('service validation errors land on the form fields', function () {
    Http::fake([intelligenceUrl('/*') => Http::response(['error' => [
        'code' => 'validation_failed', 'message' => 'The request is invalid.', 'request_id' => 'r',
        'details' => ['issues' => [['path' => 'attributes.terms', 'message' => 'Add at least one word or phrase.']]],
    ]], 422)]);

    $this->actingAs($this->admin)
        ->post(route('app.create.brand.entries.update', [$this->brandId, $this->entryId]), [...$this->entry, 'expected_version' => 1])
        ->assertSessionHasErrors(['terms' => 'Add at least one word or phrase.']);
});

test('a stale edit tells the admin to reload', function () {
    Http::fake([intelligenceUrl('/*') => Http::response(['error' => [
        'code' => 'version_conflict', 'message' => 'This entry changed since you opened it. Reload to see the latest version.', 'request_id' => 'r', 'details' => ['current_version' => 2],
    ]], 409)]);

    $this->actingAs($this->admin)
        ->post(route('app.create.brand.entries.update', [$this->brandId, $this->entryId]), [...$this->entry, 'expected_version' => 1])
        ->assertSessionHasErrors(['expected_version']);
});

test('a brand of another workspace reads as not found', function () {
    Http::fake([intelligenceUrl('/*') => Http::response(['error' => ['code' => 'not_found', 'message' => 'Brand not found.', 'request_id' => 'r']], 404)]);

    $this->actingAs($this->admin)
        ->post(route('app.create.brand.entries.store', $this->brandId), $this->entry)
        ->assertNotFound();
});

test('an outage becomes a toast, not an error page', function () {
    Http::fake([intelligenceUrl('/*') => fn () => throw new ConnectionException('Connection refused')]);

    $this->actingAs($this->admin)
        ->from(route('app.create.brand.index'))
        ->post(route('app.create.brand.entries.store', $this->brandId), $this->entry)
        ->assertRedirect(route('app.create.brand.index'))
        ->assertSessionHas('flash.error');
});

test('an admin sets the budget in dollars and the service stores micro-dollars', function () {
    Http::fake([intelligenceUrl('/*') => Http::response(['data' => []])]);

    $this->actingAs($this->admin)
        ->put(route('app.create.brand.budget.update'), ['monthly_cost_limit_usd' => 2.5, 'monthly_request_limit' => 100, 'per_minute_request_limit' => 5])
        ->assertSessionHas('flash.success');

    Http::assertSent(fn (HttpClientRequest $request) => intelligenceWireBody($request) === [
        'monthly_cost_limit_micros' => 2_500_000,
        'monthly_request_limit' => 100,
        'per_minute_request_limit' => 5,
    ] && intelligenceAssertion($request)['abl'] === ['budget.manage']);
});

test('the version history is readable by members', function () {
    Http::fake([intelligenceUrl('/*') => Http::response(['data' => [['version' => 2], ['version' => 1]]])]);

    $this->actingAs(workspaceMember($this->workspace))
        ->getJson(route('app.create.brand.entries.history', [$this->brandId, $this->entryId]))
        ->assertOk()
        ->assertJsonPath('versions.0.version', 2);
});
