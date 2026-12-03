<?php

declare(strict_types=1);

use App\Enums\Saved\CaptureSource;
use App\Models\SavedItem;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
    $this->api = createApiTestToken();
    $this->headers = ['Authorization' => "Bearer {$this->api['plain_token']}"];
    $this->post = fn (int $n): array => [
        'network' => 'linkedin',
        'url' => "https://www.linkedin.com/feed/update/urn:li:activity:{$n}/",
        'author_name' => 'Justin Welsh',
        'author_handle' => 'justinwelsh',
        'text' => 'Build once, sell twice.',
        'posted_at' => null,
        'media' => [['type' => 'image', 'url' => 'https://media.licdn.com/a.jpg', 'poster_url' => null, 'alt' => 'A chart']],
    ];
});

test('the extension saves a batch of posts and learns how many were new', function () {
    $this->withHeaders([...$this->headers, 'X-PostSensei-Client' => 'chrome-extension'])
        ->postJson(route('api.saved-items.store'), ['items' => [($this->post)(1), ($this->post)(2)]])
        ->assertCreated()
        ->assertJsonPath('created', 2)
        ->assertJsonPath('duplicates', 0)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.network', 'linkedin');

    expect(SavedItem::query()->where('workspace_id', $this->api['workspace']->id)->count())->toBe(2)
        ->and(SavedItem::query()->first()->captured_via)->toBe(CaptureSource::Extension);

    $this->flushHeaders();
    $this->withHeaders($this->headers)
        ->postJson(route('api.saved-items.store'), ['items' => [($this->post)(1), ($this->post)(3)]])
        ->assertCreated()
        ->assertJsonPath('created', 1)
        ->assertJsonPath('duplicates', 1);

    expect(SavedItem::query()->where('source_url', 'like', '%activity:3%')->sole()->captured_via)->toBe(CaptureSource::Api);
});

test('one bad link rejects the whole batch and saves nothing', function () {
    $this->withHeaders($this->headers)
        ->postJson(route('api.saved-items.store'), ['items' => [($this->post)(1), [...($this->post)(2), 'url' => 'javascript:alert(1)']]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items.1.url');

    expect(SavedItem::query()->count())->toBe(0);
});

test('a batch is at most fifty posts and never empty', function () {
    $this->withHeaders($this->headers)
        ->postJson(route('api.saved-items.store'), ['items' => array_map($this->post, range(1, 51))])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items');

    $this->withHeaders($this->headers)
        ->postJson(route('api.saved-items.store'), ['items' => []])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items');
});

test('a media link must be https', function () {
    $this->withHeaders($this->headers)
        ->postJson(route('api.saved-items.store'), ['items' => [[...($this->post)(1), 'media' => [['type' => 'image', 'url' => 'http://insecure.example/a.jpg']]]]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items.0.media.0.url');
});

test('the list shows only the token\'s workspace, filtered by network', function () {
    SavedItem::factory()->for($this->api['workspace'])->create(['network' => 'linkedin']);
    SavedItem::factory()->for($this->api['workspace'])->create(['network' => 'x']);
    SavedItem::factory()->create();

    $this->withHeaders($this->headers)
        ->getJson(route('api.saved-items.index', ['network' => 'linkedin']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.network', 'linkedin')
        ->assertJsonPath('meta.total', 1);
});

test('without a token nothing is saved', function () {
    $this->postJson(route('api.saved-items.store'), ['items' => [($this->post)(1)]])->assertUnauthorized();

    expect(SavedItem::query()->count())->toBe(0);
});

test('the response says how many saved posts were updated', function () {
    $this->withHeaders($this->headers)->postJson(route('api.saved-items.store'), ['items' => [($this->post)(1)]])->assertCreated();

    $this->withHeaders($this->headers)
        ->postJson(route('api.saved-items.store'), ['items' => [[...($this->post)(1), 'text' => 'Build once, sell twice. (edited)'], ($this->post)(1)]])
        ->assertCreated()
        ->assertJsonPath('created', 0)
        ->assertJsonPath('updated', 1)
        ->assertJsonPath('duplicates', 2);
});
