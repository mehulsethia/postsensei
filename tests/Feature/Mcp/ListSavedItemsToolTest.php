<?php

declare(strict_types=1);

use App\Enums\Intelligence\SourceNetwork;
use App\Mcp\Servers\TryPostServer;
use App\Mcp\Tools\Saved\ListSavedItemsTool;
use App\Models\SavedItem;
use App\Models\User;
use App\Models\Workspace;

beforeEach(function () {
    $owner = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $owner->id, 'account_id' => $owner->account_id]);
    $this->workspace->members()->attach($owner->id, membershipPivot('admin'));
    $this->member = User::factory()->create(['account_id' => $owner->account_id, 'current_workspace_id' => $this->workspace->id]);
    $this->workspace->members()->attach($this->member->id, membershipPivot('member'));
});

test('Claude lists the workspace\'s saved posts, newest first', function () {
    SavedItem::factory()->for($this->workspace)->create(['text' => 'Older post', 'created_at' => now()->subDay()]);
    SavedItem::factory()->for($this->workspace)->create(['text' => 'Newer post', 'author_name' => 'Justin Welsh']);
    SavedItem::factory()->create(['text' => 'Another workspace']);

    TryPostServer::actingAs($this->member)->tool(ListSavedItemsTool::class)
        ->assertOk()
        ->assertSee(['Newer post', 'Older post', 'Justin Welsh'])
        ->assertDontSee('Another workspace');
});

test('Claude filters saved posts by network and search, within a limit', function () {
    SavedItem::factory()->for($this->workspace)->create(['network' => SourceNetwork::LinkedIn, 'text' => 'Pricing lessons']);
    SavedItem::factory()->for($this->workspace)->create(['network' => SourceNetwork::LinkedIn, 'text' => 'Hiring lessons']);
    SavedItem::factory()->for($this->workspace)->create(['network' => SourceNetwork::X, 'text' => 'Pricing on X']);

    TryPostServer::actingAs($this->member)->tool(ListSavedItemsTool::class, ['network' => 'linkedin', 'search' => 'pricing', 'limit' => 5])
        ->assertOk()
        ->assertSee('Pricing lessons')
        ->assertDontSee(['Hiring lessons', 'Pricing on X']);
});

test('a limit above fifty is refused', function () {
    TryPostServer::actingAs($this->member)->tool(ListSavedItemsTool::class, ['limit' => 51])->assertHasErrors();
});
