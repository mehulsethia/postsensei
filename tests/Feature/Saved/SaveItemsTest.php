<?php

declare(strict_types=1);

use App\Actions\Saved\SaveItems;
use App\Actions\Workspace\PurgeWorkspace;
use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Saved\CaptureSource;
use App\Jobs\Saved\CopySavedItemImages;
use App\Models\Idea;
use App\Models\SavedItem;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();

    $this->user = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->user->id, 'account_id' => $this->user->account_id]);
    $this->post = [
        'network' => 'x',
        'url' => 'https://x.com/jack/status/20?s=20',
        'author_name' => 'jack',
        'author_handle' => '@jack',
        'text' => 'just setting up my twttr',
        'posted_at' => '2006-03-21T20:50:14Z',
        'media' => [],
    ];
});

test('it saves a post with who saved it and how', function () {
    Queue::fake();

    $result = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [$this->post]);

    expect($result['duplicates'])->toBe(0)
        ->and($result['created'])->toHaveCount(1);

    $item = $result['created'][0]->fresh();

    expect($item->workspace_id)->toBe($this->workspace->id)
        ->and($item->user_id)->toBe($this->user->id)
        ->and($item->network)->toBe(SourceNetwork::X)
        ->and($item->captured_via)->toBe(CaptureSource::Extension)
        ->and($item->author_handle)->toBe('jack')
        ->and($item->source_url)->toBe('https://x.com/jack/status/20?s=20')
        ->and($item->posted_at?->year)->toBe(2006);
});

test('the same post saved again with other tracking params is a duplicate', function () {
    Queue::fake();

    SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [$this->post]);
    $again = SaveItems::execute($this->workspace, $this->user, CaptureSource::Link, [[...$this->post, 'url' => 'https://www.x.com/jack/status/20']]);

    expect($again['duplicates'])->toBe(1)
        ->and($again['created'])->toBeEmpty()
        ->and(SavedItem::query()->count())->toBe(1);
});

test('one post repeated inside a batch is saved once', function () {
    Queue::fake();

    $result = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [$this->post, $this->post]);

    expect($result['created'])->toHaveCount(1)
        ->and($result['duplicates'])->toBe(1);
});

test('another workspace may save the same post', function () {
    Queue::fake();
    $other = Workspace::factory()->create(['user_id' => $this->user->id, 'account_id' => $this->user->account_id]);

    SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [$this->post]);
    $result = SaveItems::execute($other, $this->user, CaptureSource::Extension, [$this->post]);

    expect($result['created'])->toHaveCount(1);
});

test('media keeps https links only, at most four images and one video', function () {
    Queue::fake();
    $image = fn (int $n): array => ['type' => 'image', 'url' => "https://pbs.twimg.com/media/{$n}.jpg", 'poster_url' => null, 'alt' => "photo {$n}"];

    $result = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [[...$this->post, 'media' => [
        ['type' => 'image', 'url' => 'http://insecure.example/a.jpg', 'poster_url' => null, 'alt' => ''],
        ['type' => 'image', 'url' => 'javascript:alert(1)', 'poster_url' => null, 'alt' => ''],
        $image(1), $image(2), $image(3), $image(4), $image(5),
        ['type' => 'video', 'url' => 'https://video.twimg.com/a.mp4', 'poster_url' => 'https://pbs.twimg.com/poster.jpg', 'alt' => ''],
        ['type' => 'video', 'url' => 'https://video.twimg.com/b.mp4', 'poster_url' => null, 'alt' => ''],
    ]]]);

    $media = $result['created'][0]->fresh()->media;

    expect(collect($media)->pluck('url')->all())->toBe([
        'https://pbs.twimg.com/media/1.jpg',
        'https://pbs.twimg.com/media/2.jpg',
        'https://pbs.twimg.com/media/3.jpg',
        'https://pbs.twimg.com/media/4.jpg',
        'https://video.twimg.com/a.mp4',
    ])->and($media[0])->toEqual(['type' => 'image', 'url' => 'https://pbs.twimg.com/media/1.jpg', 'poster_url' => null, 'alt' => 'photo 1', 'stored_path' => null]);
});

test('long text and names are cut to their limits', function () {
    Queue::fake();

    $result = SaveItems::execute($this->workspace, $this->user, CaptureSource::Api, [[
        ...$this->post,
        'text' => str_repeat('a', 12000),
        'author_name' => str_repeat('b', 300),
    ]]);

    $item = $result['created'][0]->fresh();

    expect(mb_strlen($item->text))->toBe(10000)
        ->and(mb_strlen($item->author_name))->toBe(200);
});

test('each new item queues the copy of its images', function () {
    Queue::fake();

    SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [$this->post, [...$this->post, 'url' => 'https://x.com/jack/status/21']]);
    SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [$this->post]);

    Queue::assertPushed(CopySavedItemImages::class, 2);
});

test('only the card\'s image is copied, as a JPEG preview at most 600 pixels wide', function () {
    Queue::fake();
    $large = UploadedFile::fake()->image('photo.png', 1600, 900)->getContent();
    Http::fake([
        'https://pbs.twimg.com/media/first.png' => Http::response($large, 200, ['Content-Type' => 'image/png']),
        'https://pbs.twimg.com/media/second.jpg' => Http::response($large, 200, ['Content-Type' => 'image/png']),
    ]);

    $item = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [[...$this->post, 'media' => [
        ['type' => 'image', 'url' => 'https://pbs.twimg.com/media/first.png', 'poster_url' => null, 'alt' => ''],
        ['type' => 'image', 'url' => 'https://pbs.twimg.com/media/second.jpg', 'poster_url' => null, 'alt' => ''],
    ]]])['created'][0];

    (new CopySavedItemImages($item))->handle();

    $media = $item->fresh()->media;
    $size = getimagesizefromstring(Storage::get($media[0]['stored_path']));

    expect($media[0]['stored_path'])->toBe("saved/{$this->workspace->id}/{$item->id}/1.jpg")
        ->and($size[0])->toBe(600)
        ->and($size[1])->toBe(338)
        ->and($size['mime'])->toBe('image/jpeg')
        ->and($media[1]['stored_path'])->toBeNull();
    Http::assertSentCount(1);
});

test('a small image is copied without being enlarged', function () {
    Queue::fake();
    Http::fake(['https://pbs.twimg.com/media/ok.jpg' => Http::response(UploadedFile::fake()->image('photo.jpg', 40, 40)->getContent(), 200, ['Content-Type' => 'image/jpeg'])]);

    $item = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [[...$this->post, 'media' => [
        ['type' => 'image', 'url' => 'https://pbs.twimg.com/media/ok.jpg', 'poster_url' => null, 'alt' => ''],
    ]]])['created'][0];

    (new CopySavedItemImages($item))->handle();

    expect(getimagesizefromstring(Storage::get($item->fresh()->media[0]['stored_path']))[0])->toBe(40);
});

test('an image that cannot be fetched keeps its link and no copy', function () {
    Queue::fake();
    Http::fake(['https://pbs.twimg.com/media/gone.jpg' => Http::response('', 404)]);

    $item = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [[...$this->post, 'media' => [
        ['type' => 'image', 'url' => 'https://pbs.twimg.com/media/gone.jpg', 'poster_url' => null, 'alt' => ''],
    ]]])['created'][0];

    (new CopySavedItemImages($item))->handle();

    expect($item->fresh()->media[0])->toMatchArray(['url' => 'https://pbs.twimg.com/media/gone.jpg', 'stored_path' => null]);
});

test('a post that leads with a video copies no image', function () {
    Queue::fake();
    Http::fake();

    $item = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [[...$this->post, 'media' => [
        ['type' => 'video', 'url' => 'https://video.example/v.mp4', 'poster_url' => 'https://pbs.twimg.com/media/poster.jpg', 'alt' => ''],
        ['type' => 'image', 'url' => 'https://pbs.twimg.com/media/later.jpg', 'poster_url' => null, 'alt' => ''],
    ]]])['created'][0];

    (new CopySavedItemImages($item))->handle();

    expect($item->fresh()->media[1]['stored_path'])->toBeNull();
    Http::assertNothingSent();
});

test('deleting an item deletes its stored images', function () {
    $item = SavedItem::factory()->for($this->workspace)->create();
    Storage::put("saved/{$this->workspace->id}/{$item->id}/1.jpg", 'x');
    $item->update(['media' => [['type' => 'image', 'url' => 'https://a.example/1.jpg', 'poster_url' => null, 'alt' => '', 'stored_path' => "saved/{$this->workspace->id}/{$item->id}/1.jpg"]]]);

    $item->delete();

    Storage::assertMissing("saved/{$this->workspace->id}/{$item->id}/1.jpg");
});

test('purging a workspace removes its saved images', function () {
    $item = SavedItem::factory()->for($this->workspace)->create();
    Storage::put("{$item->storageDirectory()}/1.jpg", 'x');

    PurgeWorkspace::execute($this->workspace);

    Storage::assertMissing("{$item->storageDirectory()}/1.jpg");
});

test('saving a post again refreshes what was captured, keeping its idea and who saved it', function () {
    Queue::fake();
    $first = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [[...$this->post, 'author_name' => 'Status is reachable', 'author_handle' => 'ACoAAxyz', 'text' => 'Short']])['created'][0];
    $idea = Idea::factory()->for($this->workspace)->create();
    $first->update(['idea_id' => $idea->id]);
    $other = User::factory()->create(['account_id' => $this->user->account_id]);

    $result = SaveItems::execute($this->workspace, $other, CaptureSource::Extension, [[
        ...$this->post,
        'author_name' => 'jack',
        'author_handle' => '',
        'text' => 'just setting up my twttr, the whole post',
        'media' => [['type' => 'image', 'url' => 'https://pbs.twimg.com/media/new.jpg', 'poster_url' => null, 'alt' => '']],
    ]]);

    $item = $first->fresh();

    expect($result['duplicates'])->toBe(1)
        ->and($result['created'])->toBeEmpty()
        ->and($item->author_name)->toBe('jack')
        ->and($item->author_handle)->toBe('')
        ->and($item->text)->toBe('just setting up my twttr, the whole post')
        ->and($item->media[0]['url'])->toBe('https://pbs.twimg.com/media/new.jpg')
        ->and($item->idea_id)->toBe($idea->id)
        ->and($item->user_id)->toBe($this->user->id);
    Queue::assertPushed(CopySavedItemImages::class, 2);
});

test('saving a post again with less captured keeps what was there', function () {
    Queue::fake();
    $first = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [[...$this->post, 'text' => 'The full text of the post', 'media' => [['type' => 'image', 'url' => 'https://pbs.twimg.com/media/a.jpg', 'poster_url' => null, 'alt' => '']]]])['created'][0];

    SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [[...$this->post, 'author_name' => '', 'text' => '', 'media' => []]]);

    $item = $first->fresh();

    expect($item->text)->toBe('The full text of the post')
        ->and($item->author_name)->toBe('jack')
        ->and($item->media)->toHaveCount(1);
});

test('saving an unchanged post again changes nothing and copies no images, even when its image links were re-signed', function () {
    Queue::fake();
    $image = fn (string $signature): array => ['type' => 'image', 'url' => "https://media.licdn.com/dms/image/post.jpg?e=1&t={$signature}", 'poster_url' => null, 'alt' => ''];
    $first = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [[...$this->post, 'media' => [$image('a')]]])['created'][0];
    $before = $first->fresh()->updated_at;
    $this->travel(1)->minutes();

    $result = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [[...$this->post, 'media' => [$image('b')]]]);

    expect($result['duplicates'])->toBe(1)
        ->and($result['updated'])->toBe(0)
        ->and($first->fresh()->updated_at->equalTo($before))->toBeTrue();
    Queue::assertPushed(CopySavedItemImages::class, 1);
});

test('a post whose text changed is reported as updated', function () {
    Queue::fake();
    SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [$this->post]);

    $result = SaveItems::execute($this->workspace, $this->user, CaptureSource::Extension, [[...$this->post, 'text' => 'just setting up my twttr (edited)']]);

    expect($result['updated'])->toBe(1)
        ->and($result['duplicates'])->toBe(1);
    Queue::assertPushed(CopySavedItemImages::class, 1);
});
