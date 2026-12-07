<?php

declare(strict_types=1);

use App\Actions\Workspace\DeleteWorkspace;
use App\Exceptions\Intelligence\IntelligenceException;
use App\Jobs\Intelligence\PurgeIntelligenceWorkspace;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->owner->id, 'account_id' => $this->owner->account_id]);
    $this->workspace->members()->attach($this->owner->id, membershipPivot('admin'));
    Workspace::factory()->create(['user_id' => $this->owner->id, 'account_id' => $this->owner->account_id]);
});

test('deleting a workspace queues the purge of its Brand Brain', function () {
    enableIntelligence();
    Queue::fake();

    DeleteWorkspace::execute($this->workspace);

    Queue::assertPushed(PurgeIntelligenceWorkspace::class, fn (PurgeIntelligenceWorkspace $job): bool => $job->workspaceId === $this->workspace->id
        && $job->userId === $this->owner->id);
});

test('nothing is queued when the Brand Brain is off', function () {
    config(['intelligence.enabled' => false]);
    Queue::fake();

    DeleteWorkspace::execute($this->workspace);

    Queue::assertNotPushed(PurgeIntelligenceWorkspace::class);
});

test('the purge asks the service to delete the workspace with the purge ability only', function () {
    enableIntelligence();
    Http::fake([intelligenceUrl('/v1/workspace') => Http::response(null, 204)]);

    (new PurgeIntelligenceWorkspace($this->owner->id, $this->workspace->id))->handle(app(IntelligenceClient::class));

    Http::assertSent(function (HttpClientRequest $request): bool {
        $claims = intelligenceAssertion($request);

        return $request->method() === 'DELETE'
            && $claims['abl'] === ['workspace.purge']
            && $claims['wid'] === $this->workspace->id;
    });
});

test('a refused purge fails the job so the queue retries it', function () {
    enableIntelligence();
    Http::fake([intelligenceUrl('/v1/workspace') => Http::response(null, 503)]);

    (new PurgeIntelligenceWorkspace($this->owner->id, $this->workspace->id))->handle(app(IntelligenceClient::class));
})->throws(IntelligenceException::class);
