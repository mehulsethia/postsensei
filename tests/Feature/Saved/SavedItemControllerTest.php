<?php

declare(strict_types=1);

use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Saved\CaptureSource;
use App\Models\Idea;
use App\Models\SavedItem;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Saved\SavedUrl;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Storage::fake();
    Queue::fake();

    $this->user = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->user->id, 'account_id' => $this->user->account_id]);
    $this->workspace->members()->attach($this->user->id, membershipPivot('admin'));
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
    $this->other = Workspace::factory()->create();
});

test('the Saved page lists this workspace\'s items, newest first', function () {
    $old = SavedItem::factory()->for($this->workspace)->create(['created_at' => now()->subDay(), 'text' => 'older']);
    $new = SavedItem::factory()->for($this->workspace)->create(['text' => 'newer']);
    SavedItem::factory()->for($this->other)->create(['text' => 'someone else']);

    $this->actingAs($this->user)
        ->get(route('app.create.saved.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('create/Saved')
            ->where('hasData', true)
            ->has('items.data', 2)
            ->where('items.data.0.id', $new->id)
            ->where('items.data.1.id', $old->id)
            ->has('networks'));
});

test('the Saved page filters by network and searches the author', function () {
    SavedItem::factory()->for($this->workspace)->create(['network' => SourceNetwork::LinkedIn, 'author_name' => 'Justin Welsh']);
    SavedItem::factory()->for($this->workspace)->create(['network' => SourceNetwork::LinkedIn, 'author_name' => 'Someone Else']);
    SavedItem::factory()->for($this->workspace)->create(['network' => SourceNetwork::X, 'author_name' => 'Justin Welsh']);

    $this->actingAs($this->user)
        ->get(route('app.create.saved.index', ['network' => 'linkedin', 'search' => 'justin']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.network', 'linkedin')
            ->where('filters', ['network' => 'linkedin', 'search' => 'justin']));
});

test('an empty Saved page says there is nothing yet', function () {
    $this->actingAs($this->user)
        ->get(route('app.create.saved.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('hasData', false)->has('items.data', 0));
});

test('a saved post carries the network\'s official embed when it has one', function () {
    $reel = SavedItem::factory()->for($this->workspace)->create([
        'network' => SourceNetwork::Instagram,
        'source_url' => 'https://www.instagram.com/reel/DgdXP7MBPFz/',
        'created_at' => now()->subMinute(),
    ]);
    $page = SavedItem::factory()->for($this->workspace)->create([
        'network' => SourceNetwork::Web,
        'source_url' => 'https://example.com/article',
    ]);

    $this->actingAs($this->user)
        ->get(route('app.create.saved.index'))
        ->assertInertia(fn (AssertableInertia $inertia) => $inertia
            ->where('items.data.0.id', $page->id)
            ->where('items.data.0.embed_url', null)
            ->where('items.data.1.id', $reel->id)
            ->where('items.data.1.embed_url', 'https://www.instagram.com/p/DgdXP7MBPFz/embed/captioned/'));
});

test('pasting a link reads the post and saves it', function () {
    Http::fake([config('trypost.platforms.x.thread_reader').'/2/status/1901' => Http::response(['code' => 200, 'status' => [
        'id' => '1901',
        'url' => 'https://x.com/someone/status/1901',
        'text' => 'The best content frameworks: AIDA and PAS.',
        'author' => ['name' => 'Some One', 'screen_name' => 'someone'],
        'media' => ['photos' => [['url' => 'https://pbs.twimg.com/media/a.jpg', 'altText' => 'A chart']]],
    ]])]);

    $this->actingAs($this->user)
        ->from(route('app.create.saved.index'))
        ->post(route('app.create.saved.store'), ['url' => 'https://x.com/someone/status/1901?s=20'])
        ->assertRedirect(route('app.create.saved.index'))
        ->assertSessionHas('flash.success', 'Saved.');

    $item = SavedItem::query()->sole();

    expect($item->captured_via)->toBe(CaptureSource::Link)
        ->and($item->user_id)->toBe($this->user->id)
        ->and($item->text)->toBe('The best content frameworks: AIDA and PAS.')
        ->and($item->media[0]['url'])->toBe('https://pbs.twimg.com/media/a.jpg');
});

test('pasting a link already saved says so and saves nothing new', function () {
    SavedItem::factory()->for($this->workspace)->create(['source_url' => 'https://x.com/someone/status/1901', 'url_hash' => SavedUrl::hash('https://x.com/someone/status/1901'), 'author_name' => 'A', 'author_handle' => 'a', 'text' => 'Hi', 'media' => []]);
    Http::fake([config('trypost.platforms.x.thread_reader').'/2/status/1901' => Http::response(['code' => 200, 'status' => [
        'id' => '1901', 'url' => 'https://x.com/someone/status/1901', 'text' => 'Hi', 'author' => ['name' => 'A', 'screen_name' => 'a'],
    ]])]);

    $this->actingAs($this->user)
        ->post(route('app.create.saved.store'), ['url' => 'https://x.com/someone/status/1901'])
        ->assertSessionHas('flash.success', 'Already in Saved.');

    expect(SavedItem::query()->count())->toBe(1);
});

test('a link that cannot be read is an error on the link field', function () {
    Http::fake([config('trypost.platforms.x.thread_reader').'/*' => Http::response(['code' => 404], 404)]);

    $this->actingAs($this->user)
        ->post(route('app.create.saved.store'), ['url' => 'https://x.com/someone/status/1'])
        ->assertSessionHasErrors('url');

    expect(SavedItem::query()->count())->toBe(0);
});

test('dismissing deletes the item, and another workspace\'s item is not found', function () {
    $item = SavedItem::factory()->for($this->workspace)->create();
    $foreign = SavedItem::factory()->for($this->other)->create();

    $this->actingAs($this->user)->delete(route('app.create.saved.destroy', $item))->assertRedirect();
    $this->actingAs($this->user)->delete(route('app.create.saved.destroy', $foreign))->assertNotFound();

    expect(SavedItem::query()->find($item->id))->toBeNull()
        ->and(SavedItem::query()->find($foreign->id))->not->toBeNull();
});

test('keeping an item as an idea copies its text with the source link', function () {
    $item = SavedItem::factory()->for($this->workspace)->create([
        'text' => "Ship small, ship often.\nThen measure.",
        'source_url' => 'https://x.com/someone/status/1',
    ]);

    $this->actingAs($this->user)
        ->post(route('app.create.saved.idea', $item))
        ->assertRedirect()
        ->assertSessionHas('flash.success', 'Kept as an idea.');

    $idea = Idea::query()->sole();

    expect($idea->workspace_id)->toBe($this->workspace->id)
        ->and($idea->title)->toBe('Ship small, ship often.')
        ->and($idea->body)->toBe("Ship small, ship often.\nThen measure.\n\nSource: https://x.com/someone/status/1")
        ->and($item->fresh()->idea_id)->toBe($idea->id);
});

test('keeping another workspace\'s item as an idea is not found', function () {
    $foreign = SavedItem::factory()->for($this->other)->create();

    $this->actingAs($this->user)->post(route('app.create.saved.idea', $foreign))->assertNotFound();

    expect(Idea::query()->count())->toBe(0);
});

test('remixing an item returns it as a Remix source', function () {
    $item = SavedItem::factory()->for($this->workspace)->create([
        'network' => SourceNetwork::LinkedIn,
        'author_name' => 'Justin Welsh',
        'text' => 'Build in public.',
    ]);

    $this->actingAs($this->user)
        ->postJson(route('app.create.saved.remix', $item))
        ->assertOk()
        ->assertJsonPath('source.network', 'linkedin')
        ->assertJsonPath('source.author_name', 'Justin Welsh')
        ->assertJsonPath('source.text', 'Build in public.')
        ->assertJsonPath('has_text', true);
});

test('remixing another workspace\'s item is not found', function () {
    $foreign = SavedItem::factory()->for($this->other)->create();

    $this->actingAs($this->user)->postJson(route('app.create.saved.remix', $foreign))->assertNotFound();
});

test('Remix opened from a saved post is told which one, and never another workspace\'s', function () {
    enableIntelligence();
    Http::fake([intelligenceUrl('/v1/brands') => Http::response(['data' => []])]);
    $item = SavedItem::factory()->for($this->workspace)->create();
    $foreign = SavedItem::factory()->for($this->other)->create();

    $this->actingAs($this->user)
        ->get(route('app.create.remix.index', ['saved' => $item->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('savedItemId', $item->id));

    $this->actingAs($this->user)
        ->get(route('app.create.remix.index', ['saved' => $foreign->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('savedItemId', null));

    $this->actingAs($this->user)
        ->get(route('app.create.remix.index', ['saved' => 'not-a-uuid']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('savedItemId', null));
});
