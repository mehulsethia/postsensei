<?php

declare(strict_types=1);

use App\Enums\Intelligence\Ability;
use App\Exceptions\Intelligence\IntelligenceException;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Intelligence\AssertionSigner;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    enableIntelligence();

    $this->admin = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->admin->id, 'account_id' => $this->admin->account_id]);
    $this->workspace->members()->attach($this->admin->id, membershipPivot('admin'));
    $this->admin->update(['current_workspace_id' => $this->workspace->id]);
    $this->client = app(IntelligenceClient::class);
    $this->brandId = '0193a4b2-0000-7000-8000-000000000001';
    $this->entryId = '0193a4b2-0000-7000-8000-000000000003';
});

describe('request bodies match the contract fixtures', function () {
    beforeEach(fn () => Http::fake([intelligenceUrl('/*') => Http::response(['data' => ['id' => 'x', 'status' => 'active']])]));

    test('create brand', function () {
        $this->client->createBrand($this->admin, $this->workspace, ['name' => 'Mehul Sethia', 'description' => 'Founder writing about building in public.']);

        Http::assertSent(fn (HttpClientRequest $request) => $request->method() === 'POST'
            && $request->url() === intelligenceUrl('/v1/brands')
            && intelligenceWireBody($request) === intelligenceFixture('create_brand'));
    });

    test('update brand', function () {
        $this->client->updateBrand($this->admin, $this->workspace, $this->brandId, [
            'name' => 'Mehul Sethia',
            'description' => 'Founder writing about building in public.',
            'status' => 'archived',
        ]);

        Http::assertSent(fn (HttpClientRequest $request) => $request->method() === 'PATCH' && intelligenceWireBody($request) === intelligenceFixture('update_brand'));
    });

    test('create entry', function () {
        $this->client->createEntry($this->admin, $this->workspace, $this->brandId, [
            'kind' => 'fact',
            'title' => 'Founded Kaizen Ventures',
            'body' => 'I founded Kaizen Ventures in 2021.',
            'terms' => [],
            'source_url' => 'https://example.com/about',
            'verification' => 'confirmed',
            'sensitivity' => 'normal',
            'source_reference' => 'LinkedIn about section',
        ]);

        Http::assertSent(fn (HttpClientRequest $request) => $request->url() === intelligenceUrl("/v1/brands/{$this->brandId}/entries")
            && intelligenceWireBody($request) === intelligenceFixture('create_entry'));
    });

    test('create entry with words, trimmed and de-duplicated', function () {
        $this->client->createEntry($this->admin, $this->workspace, $this->brandId, [
            'kind' => 'lexicon_avoid',
            'title' => 'Hype words',
            'body' => null,
            'terms' => [' synergy ', 'game-changer', 'Synergy', ''],
            'verification' => 'confirmed',
            'sensitivity' => 'normal',
            'source_reference' => null,
        ]);

        Http::assertSent(fn (HttpClientRequest $request) => intelligenceWireBody($request) === intelligenceFixture('create_entry.lexicon'));
    });

    test('revise entry sends attributes as an object, never a list', function () {
        $this->client->reviseEntry($this->admin, $this->workspace, $this->brandId, $this->entryId, [
            'title' => 'Founded Kaizen Ventures',
            'body' => 'I founded Kaizen Ventures in 2020.',
            'verification' => 'confirmed',
            'sensitivity' => 'normal',
            'source_reference' => null,
            'expected_version' => 1,
            'change_reason' => 'The founding year was wrong.',
            'is_correction' => true,
        ]);

        Http::assertSent(fn (HttpClientRequest $request) => $request->url() === intelligenceUrl("/v1/brands/{$this->brandId}/entries/{$this->entryId}/versions")
            && intelligenceWireBody($request) === intelligenceFixture('revise_entry')
            && str_contains($request->body(), '"attributes":{}'));
    });

    test('change entry status', function () {
        $this->client->changeEntryStatus($this->admin, $this->workspace, $this->brandId, $this->entryId, [
            'status' => 'archived',
            'expected_version' => 2,
            'change_reason' => 'No longer true.',
        ]);

        Http::assertSent(fn (HttpClientRequest $request) => intelligenceWireBody($request) === intelligenceFixture('change_entry_status'));
    });

    test('generate draft maps the page request key to the idempotency key', function () {
        $this->client->generateDraft($this->admin, $this->workspace, $this->brandId, [
            'request_key' => '0193a4b2-0000-7000-8000-0000000000aa',
            'objective' => 'share_story',
            'pillar_entry_id' => '0193a4b2-0000-7000-8000-000000000002',
            'topic' => 'What 90 days of daily writing taught me',
            'instructions' => 'Keep it under 200 words.',
            'platform' => 'linkedin',
            'length' => 'medium',
        ]);

        Http::assertSent(fn (HttpClientRequest $request) => $request->url() === intelligenceUrl('/v1/generations')
            && intelligenceWireBody($request) === intelligenceFixture('generate_draft'));
    });

    test('generate a draft from a source post, with a framework and the user\'s take', function () {
        $this->client->generateDraft($this->admin, $this->workspace, $this->brandId, [
            'request_key' => '0193a4b2-0000-7000-8000-0000000000ab',
            'objective' => 'educate',
            'pillar_entry_id' => null,
            'topic' => '',
            'instructions' => '',
            'platform' => 'linkedin',
            'length' => 'short',
            'framework' => 'pas',
            'mode' => 'own_take',
            'take' => 'Frameworks help, but only after you have something to say.',
            'source' => intelligenceFixture('generate_draft.remix')['source'],
        ]);

        Http::assertSent(fn (HttpClientRequest $request) => intelligenceWireBody($request) === intelligenceFixture('generate_draft.remix'));
    });

    test('suggest angles on a source post', function () {
        $this->client->suggestAngles($this->admin, $this->workspace, $this->brandId, [
            'request_key' => '0193a4b2-0000-7000-8000-0000000000ac',
            'platform' => 'linkedin',
            'source' => intelligenceFixture('suggest_angles')['source'],
        ]);

        Http::assertSent(fn (HttpClientRequest $request) => $request->url() === intelligenceUrl('/v1/angles')
            && intelligenceWireBody($request) === intelligenceFixture('suggest_angles'));
    });

    test('update budget', function () {
        $this->client->updateBudget($this->admin, $this->workspace, [
            'monthly_cost_limit_micros' => 5_000_000,
            'monthly_request_limit' => 500,
            'per_minute_request_limit' => 10,
        ]);

        Http::assertSent(fn (HttpClientRequest $request) => $request->method() === 'PUT' && intelligenceWireBody($request) === intelligenceFixture('update_budget'));
    });

    test('brand context carries the context.export ability only', function () {
        $this->client->brandContext($this->admin, $this->workspace, $this->brandId, [
            'topic' => 'Hiring the first engineer',
            'platform' => 'linkedin',
        ]);

        Http::assertSent(fn (HttpClientRequest $request) => $request->method() === 'POST'
            && $request->url() === intelligenceUrl("/v1/brands/{$this->brandId}/context")
            && intelligenceWireBody($request) === intelligenceFixture('brand_context')
            && data_get(intelligenceAssertion($request), 'abl') === ['context.export']);
    });
});

describe('assertions', function () {
    test('carry the current workspace, the user and only the ability of the call', function () {
        Http::fake([intelligenceUrl('/*') => Http::response(['data' => []])]);

        $this->client->brands($this->admin, $this->workspace);
        $this->client->createBrand($this->admin, $this->workspace, ['name' => 'Brand']);

        $claims = Http::recorded()->map(fn (array $pair) => intelligenceAssertion($pair[0]));

        expect($claims[0])->toMatchArray([
            'iss' => 'postsensei-laravel',
            'aud' => 'postsensei-intelligence',
            'sub' => $this->admin->id,
            'wid' => $this->workspace->id,
            'abl' => ['brand.read'],
        ])
            ->and($claims[0]['exp'] - $claims[0]['iat'])->toBe(60)
            ->and($claims[1]['abl'])->toBe(['brand.write'])
            ->and($claims[0]['jti'])->not->toBe($claims[1]['jti']);

        Http::assertSent(fn (HttpClientRequest $request) => filled($request->header('X-Request-Id')[0] ?? null));
    });

    test('refuse a secret too short to be safe', function () {
        config(['intelligence.assertion.secret' => 'short']);

        app(AssertionSigner::class)->sign($this->admin, $this->workspace, [Ability::BrandRead]);
    })->throws(RuntimeException::class, 'at least 32 characters');

    test('are never minted for an ability the user lacks', function () {
        Http::fake();
        $member = workspaceMember($this->workspace);

        expect(fn () => $this->client->createBrand($member, $this->workspace, ['name' => 'Mine']))->toThrow(AuthorizationException::class);
        expect(fn () => $this->client->updateBudget($member, $this->workspace, ['monthly_cost_limit_micros' => 1, 'monthly_request_limit' => 1, 'per_minute_request_limit' => 1]))
            ->toThrow(AuthorizationException::class);
        expect(fn () => $this->client->brands(workspaceOutsider($this->workspace), $this->workspace))->toThrow(AuthorizationException::class);

        Http::assertNothingSent();
    });
});

describe('failures', function () {
    test('an unreachable service is reported as unavailable', function () {
        Http::fake([intelligenceUrl('/*') => fn () => throw new ConnectionException('Connection refused')]);

        expect(fn () => $this->client->brands($this->admin, $this->workspace))
            ->toThrow(fn (IntelligenceException $exception) => expect($exception->isUnavailable())->toBeTrue());
    });

    test('a server error is reported as unavailable without leaking its body', function () {
        Http::fake([intelligenceUrl('/*') => Http::response(['error' => ['code' => 'internal_error', 'message' => 'stack trace here']], 500)]);

        expect(fn () => $this->client->brands($this->admin, $this->workspace))
            ->toThrow(fn (IntelligenceException $exception) => expect($exception->getMessage())->not->toContain('stack trace'));
    });

    test('a refused request keeps the service error code and details', function () {
        Http::fake([intelligenceUrl('/*') => Http::response([
            'error' => ['code' => 'version_conflict', 'message' => 'This entry changed.', 'request_id' => 'r', 'details' => ['current_version' => 3]],
        ], 409)]);

        expect(fn () => $this->client->changeEntryStatus($this->admin, $this->workspace, $this->brandId, $this->entryId, ['status' => 'archived', 'expected_version' => 1]))
            ->toThrow(fn (IntelligenceException $exception) => expect([$exception->errorCode, $exception->status, $exception->details])
                ->toBe(['version_conflict', 409, ['current_version' => 3]]));
    });

    test('a failed generation keeps its own code rather than reading as an outage', function () {
        Http::fake([intelligenceUrl('/*') => Http::response(['error' => ['code' => 'generation_failed', 'message' => 'The draft could not be generated.', 'request_id' => 'r']], 502)]);

        expect(fn () => $this->client->generateDraft($this->admin, $this->workspace, $this->brandId, intelligenceFixture('generate_draft')))
            ->toThrow(fn (IntelligenceException $exception) => expect($exception->errorCode)->toBe('generation_failed'));
    });
});
