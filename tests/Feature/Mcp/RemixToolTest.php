<?php

declare(strict_types=1);

use App\Enums\Intelligence\Framework;
use App\Mcp\Prompts\WritePostPrompt;
use App\Mcp\Servers\TryPostServer;
use App\Mcp\Tools\BrandBrain\ListContentFrameworksTool;
use App\Mcp\Tools\Remix\ReadSourcePostTool;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    enableIntelligence();

    $owner = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $owner->id, 'account_id' => $owner->account_id]);
    $this->workspace->members()->attach($owner->id, membershipPivot('admin'));
    $this->member = User::factory()->create(['account_id' => $owner->account_id, 'current_workspace_id' => $this->workspace->id]);
    $this->workspace->members()->attach($this->member->id, membershipPivot('member'));
});

test('Claude lists every framework with its steps', function () {
    TryPostServer::actingAs($this->member)->tool(ListContentFrameworksTool::class)
        ->assertOk()
        ->assertSee(['"value":"pas"', 'Problem', 'Agitate', 'Before-After-Bridge', 'QUEST'])
        ->assertStructuredContent(['frameworks' => array_map(fn (Framework $framework): array => $framework->toOption(), Framework::cases())]);
});

test('Claude reads a post from a link, without copying its media into the workspace', function () {
    Http::fake([config('trypost.platforms.x.thread_reader').'/2/status/1901' => Http::response(['status' => [
        'id' => '1901',
        'text' => 'Frameworks for building authority.',
        'author' => ['name' => 'Some One', 'screen_name' => 'someone'],
        'media' => ['photos' => [['url' => 'https://pbs.twimg.com/media/a.jpg']]],
    ]])]);

    TryPostServer::actingAs($this->member)->tool(ReadSourcePostTool::class, ['url' => 'https://x.com/someone/status/1901'])
        ->assertOk()
        ->assertSee(['Frameworks for building authority.', 'someone', 'pbs.twimg.com', 'network_label']);

    expect($this->workspace->media()->count())->toBe(0);
});

test('a post behind a sign-in wall comes back as an error that asks for the text', function () {
    TryPostServer::actingAs($this->member)->tool(ReadSourcePostTool::class, ['url' => 'https://www.threads.com/@someone/post/DAbc123'])
        ->assertHasErrors(['Threads only shows this post to signed-in people']);
});

test('the read tool is only offered with the Brand Brain service', function () {
    config(['intelligence.enabled' => false]);

    expect(app(ReadSourcePostTool::class)->eligibleForRegistration())->toBeFalse()
        ->and(app(ListContentFrameworksTool::class)->eligibleForRegistration())->toBeTrue();
});

test('the write-post prompt follows a chosen framework, or offers the list', function () {
    TryPostServer::actingAs($this->member)->prompt(WritePostPrompt::class, ['topic' => 'Hiring', 'framework' => 'bab'])
        ->assertOk()
        ->assertSee(['Before-After-Bridge framework', 'Before → After → Bridge']);

    TryPostServer::actingAs($this->member)->prompt(WritePostPrompt::class, ['topic' => 'Hiring'])
        ->assertOk()
        ->assertSee('list-content-frameworks-tool');
});
