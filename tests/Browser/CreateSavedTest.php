<?php

declare(strict_types=1);

use App\Enums\Intelligence\SourceNetwork;
use App\Models\Idea;
use App\Models\SavedItem;
use App\Models\User;
use App\Models\Workspace;

/**
 * Create > Saved: posts saved elsewhere are listed as captured, kept as ideas or dismissed.
 *
 * @return array{0: User, 1: Workspace}
 */
function createSavedSetup(): array
{
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create(['account_id' => $user->account_id, 'user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    subscribeAccount($user->account);
    connectAiTo($user->fresh());

    return [$user->fresh(), $workspace];
}

test('a saved post shows its captured text as text, never as markup', function () {
    [$user, $workspace] = createSavedSetup();
    $item = SavedItem::factory()->for($workspace)->create([
        'author_name' => 'Justin Welsh',
        'text' => '<b>Bold claim</b><script>window.__ran = true</script> and a plain line.',
    ]);
    $this->actingAs($user);

    $page = visit(route('app.create.saved.index'));
    waitFor($page, "@saved-item-{$item->id}");

    $page->assertSeeIn("@saved-item-{$item->id}", 'Justin Welsh')
        ->assertSeeIn("@saved-item-{$item->id}", '<b>Bold claim</b>')
        ->assertScript('window.__ran === undefined', true)
        ->assertNoJavaScriptErrors();
});

test('keeping a saved post as an idea marks it as in Ideas', function () {
    [$user, $workspace] = createSavedSetup();
    $item = SavedItem::factory()->for($workspace)->create(['text' => 'Ship small, ship often.']);
    $this->actingAs($user);

    $page = visit(route('app.create.saved.index'));
    waitFor($page, "@saved-item-idea-{$item->id}");
    $page->click("@saved-item-idea-{$item->id}");

    waitFor($page, "@saved-item-kept-{$item->id}");
    expect(Idea::query()->where('workspace_id', $workspace->id)->value('title'))->toBe('Ship small, ship often.');
    $page->assertNoJavaScriptErrors();
});

test('dismissing a saved post removes it after confirming', function () {
    [$user, $workspace] = createSavedSetup();
    $item = SavedItem::factory()->for($workspace)->create();
    $keep = SavedItem::factory()->for($workspace)->create();
    $this->actingAs($user);

    $page = visit(route('app.create.saved.index'));
    waitFor($page, "@saved-item-dismiss-{$item->id}");
    $page->click("@saved-item-dismiss-{$item->id}");
    waitForOpen($page, '@confirm-delete-modal');
    $page->click('@saved-dismiss-confirm');

    waitForGone($page, "@saved-item-{$item->id}");
    $page->assertPresent("@saved-item-{$keep->id}")->assertNoJavaScriptErrors();
    expect(SavedItem::query()->find($item->id))->toBeNull();
});

test('View original opens the network\'s embed of the post only when asked', function () {
    [$user, $workspace] = createSavedSetup();
    config()->set('trypost.saved.embeds.x', config('app.url'));
    $item = SavedItem::factory()->for($workspace)->create([
        'network' => SourceNetwork::X,
        'source_url' => 'https://x.com/jack/status/20',
    ]);
    $page = SavedItem::factory()->for($workspace)->create([
        'network' => SourceNetwork::Web,
        'source_url' => 'https://example.com/article',
        'created_at' => now()->subMinute(),
    ]);
    $this->actingAs($user);

    $browser = visit(route('app.create.saved.index'));
    waitFor($browser, "@saved-item-original-{$item->id}");
    $browser->assertMissing("@saved-item-original-{$page->id}")
        ->assertMissing('@saved-embed-frame');

    $browser->click("@saved-item-original-{$item->id}");
    waitForOpen($browser, "@saved-embed-dialog-{$item->id}");

    $expected = config('app.url').'/embed/Tweet.html?id=20&dnt=true';
    waitForState($browser, '@saved-embed-frame', "element.getAttribute('src') === ".json_encode($expected));
    $browser->assertNoJavaScriptErrors();
});
