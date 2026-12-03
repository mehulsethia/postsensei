<?php

declare(strict_types=1);

use App\Ai\Agents\SourceScreenshotReader;
use App\Enums\Intelligence\Framework;
use App\Models\Media;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Access\Response as AuthResponse;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    enableIntelligence();
    Storage::fake();

    $this->admin = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->admin->id, 'account_id' => $this->admin->account_id]);
    $this->workspace->members()->attach($this->admin->id, membershipPivot('admin'));
    $this->admin->update(['current_workspace_id' => $this->workspace->id]);
    $this->brandId = '0193a4b2-0000-7000-8000-000000000001';
    $this->source = [
        'network' => 'threads',
        'url' => null,
        'author_name' => 'Chase Dimond',
        'author_handle' => 'chasehunterdimond',
        'text' => 'The best social media content frameworks for building authority: AIDA, STAR, FAB.',
        'media_notes' => '',
    ];
    $this->draft = [
        'request_key' => '0193a4b2-0000-7000-8000-0000000000ab',
        'mode' => 'replicate',
        'framework' => 'pas',
        'objective' => 'educate',
        'platform' => 'linkedin',
        'length' => 'short',
        'source' => $this->source,
    ];
});

test('the Remix page lists active brands, the frameworks and the ways to use a post', function () {
    Http::fake([intelligenceUrl('/v1/brands') => Http::response(['data' => [
        ['id' => $this->brandId, 'name' => 'Mehul', 'status' => 'active'],
        ['id' => '0193a4b2-0000-7000-8000-000000000009', 'name' => 'Old', 'status' => 'archived'],
    ]])]);

    $this->actingAs($this->admin)
        ->get(route('app.create.remix.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('create/Remix')
            ->where('unavailable', false)
            ->where('brands', [['id' => $this->brandId, 'name' => 'Mehul']])
            ->has('options.frameworks', count(Framework::cases()))
            ->where('options.frameworks.0', ['value' => 'aida', 'label' => 'AIDA', 'steps' => ['Attention', 'Interest', 'Desire', 'Action'], 'best_for' => 'Moving the reader to act on something.'])
            ->where('options.modes.1.value', 'own_take')
            ->where('can.generate', true));
});

test('the page says when the Brand Brain service is down', function () {
    Http::fake([intelligenceUrl('/*') => Http::response(null, 503)]);

    $this->actingAs($this->admin)
        ->get(route('app.create.remix.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('unavailable', true)->where('brands', []));
});

test('reading a link returns the post and brings its photo in as an upload for the composer', function () {
    fakePublicDns();
    Http::fake([
        config('trypost.platforms.x.thread_reader').'/2/status/1901' => Http::response(['status' => [
            'id' => '1901',
            'url' => 'https://x.com/someone/status/1901',
            'text' => 'Frameworks for building authority.',
            'author' => ['name' => 'Some One', 'screen_name' => 'someone'],
            'media' => ['photos' => [['url' => 'https://pbs.twimg.com/media/a.jpg']]],
        ]]),
        'https://pbs.twimg.com/media/a.jpg' => Http::response(carouselTestJpeg(), 200, ['Content-Type' => 'image/jpeg']),
    ]);

    $response = $this->actingAs($this->admin)
        ->postJson(route('app.create.remix.source'), ['url' => 'https://x.com/someone/status/1901'])
        ->assertOk()
        ->assertJsonPath('source.network', 'x')
        ->assertJsonPath('source.author_handle', 'someone')
        ->assertJsonPath('source.media_notes', '1 image')
        ->assertJsonPath('has_text', true)
        ->assertJsonPath('media_count', 1)
        ->assertJsonPath('media.0.original_type', 'image');

    $media = Media::query()->findOrFail($response->json('media.0.id'));

    expect($media->workspace_id)->toBe($this->workspace->id)
        ->and($media->collection)->toBe(Media::COLLECTION_UPLOADS)
        ->and(data_get($media->meta, 'source'))->toBe('remix')
        ->and($response->json('media.0.upload_token'))->not->toBeNull()
        ->and($response->json('media.0'))->not->toHaveKey('source');
});

test('a WebP photo is brought in as a JPEG', function () {
    fakePublicDns();
    $webp = new Imagick;
    $webp->newImage(60, 40, '#3366CC', 'webp');
    Http::fake([
        config('trypost.platforms.x.thread_reader').'/2/status/1901' => Http::response(['status' => [
            'id' => '1901',
            'text' => 'A post.',
            'media' => ['photos' => [['url' => 'https://pbs.twimg.com/media/a.webp']]],
        ]]),
        'https://pbs.twimg.com/*' => Http::response($webp->getImageBlob(), 200, ['Content-Type' => 'image/webp']),
    ]);

    $response = $this->actingAs($this->admin)
        ->postJson(route('app.create.remix.source'), ['url' => 'https://x.com/someone/status/1901'])
        ->assertOk();

    expect(Media::query()->findOrFail($response->json('media.0.id'))->mime_type)->toBe('image/jpeg');
});

test('a file that is not an image or a video is never kept', function () {
    fakePublicDns();
    Http::fake([
        config('trypost.platforms.x.thread_reader').'/2/status/1901' => Http::response(['status' => [
            'id' => '1901',
            'text' => 'A post.',
            'media' => ['photos' => [['url' => 'https://pbs.twimg.com/media/a.jpg']]],
        ]]),
        'https://pbs.twimg.com/*' => Http::response('<html>not an image</html>', 200, ['Content-Type' => 'image/jpeg']),
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('app.create.remix.source'), ['url' => 'https://x.com/someone/status/1901'])
        ->assertOk()
        ->assertJsonPath('media', [])
        ->assertJsonPath('media_count', 1);

    expect(Media::query()->count())->toBe(0);
});

test('a link that cannot be read says what to do next on the url field', function () {
    $this->actingAs($this->admin)
        ->postJson(route('app.create.remix.source'), ['url' => 'https://www.threads.com/@someone/post/DAbc123'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['url' => 'Threads only shows this post to signed-in people']);
});

test('a screenshot is read into a source post by the AI', function () {
    SourceScreenshotReader::fake([[
        'text' => 'The best social media content frameworks.',
        'author_name' => 'Chase Dimond',
        'author_handle' => '@chasehunterdimond',
        'network' => 'threads',
        'media_description' => '',
    ]]);

    $this->actingAs($this->admin)
        ->post(route('app.create.remix.screenshot'), ['screenshot' => UploadedFile::fake()->image('post.png')], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('source.network', 'threads')
        ->assertJsonPath('source.author_handle', 'chasehunterdimond')
        ->assertJsonPath('source.url', null)
        ->assertJsonPath('media', []);
});

test('a screenshot with no post text is refused', function () {
    SourceScreenshotReader::fake([['text' => '', 'author_name' => '', 'author_handle' => '', 'network' => 'nonsense', 'media_description' => '']]);

    $this->actingAs($this->admin)
        ->post(route('app.create.remix.screenshot'), ['screenshot' => UploadedFile::fake()->image('post.png')], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('screenshot');
});

test('angles are suggested by the Brand Brain service for the source post', function () {
    Http::fake([intelligenceUrl('/v1/angles') => Http::response(['data' => ['id' => 'a1', 'output' => ['why_it_works' => 'A list.', 'angles' => []]]], 201)]);

    $this->actingAs($this->admin)
        ->postJson(route('app.create.remix.angles', $this->brandId), ['request_key' => 'angles-key-1', 'platform' => 'linkedin', 'source' => $this->source])
        ->assertOk()
        ->assertJsonPath('suggestion.output.why_it_works', 'A list.');

    Http::assertSent(fn (HttpClientRequest $request) => $request->url() === intelligenceUrl('/v1/angles')
        && $request['source']['author_handle'] === 'chasehunterdimond'
        && $request['brand_id'] === $this->brandId);
});

test('a draft is written from the source post with the chosen mode and framework', function () {
    Http::fake([intelligenceUrl('/v1/generations') => Http::response(['data' => ['id' => 'g1', 'output' => ['content' => 'My take.']]], 201)]);

    $this->actingAs($this->admin)
        ->postJson(route('app.create.remix.drafts', $this->brandId), $this->draft)
        ->assertOk()
        ->assertJsonPath('generation.output.content', 'My take.');

    Http::assertSent(fn (HttpClientRequest $request) => $request['mode'] === 'replicate'
        && $request['framework'] === 'pas'
        && $request['topic'] === ''
        && $request['source']['text'] === $this->source['text']);
});

test('a draft needs a take for "my own take", an angle for "angle", and a source', function (array $overrides, string $field) {
    Http::fake();

    $this->actingAs($this->admin)
        ->postJson(route('app.create.remix.drafts', $this->brandId), [...$this->draft, ...$overrides])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    Http::assertNothingSent();
})->with([
    'own take without a take' => [['mode' => 'own_take'], 'take'],
    'angle without an angle' => [['mode' => 'angle'], 'angle'],
    'no source text' => [['source' => ['network' => 'x', 'text' => '']], 'source.text'],
    'unknown framework' => [['framework' => 'nope'], 'framework'],
    'unknown network' => [['source' => ['network' => 'myspace', 'text' => 'Hi']], 'source.network'],
]);

test('Brand Brain Generate takes a framework too', function () {
    Http::fake([intelligenceUrl('/v1/generations') => Http::response(['data' => ['id' => 'g1']], 201)]);

    $this->actingAs($this->admin)
        ->postJson(route('app.create.brand.drafts.store', $this->brandId), [
            'request_key' => '0193a4b2-0000-7000-8000-0000000000aa',
            'objective' => 'educate',
            'topic' => 'Writing consistently',
            'platform' => 'linkedin',
            'length' => 'medium',
            'framework' => 'bab',
        ])
        ->assertOk();

    Http::assertSent(fn (HttpClientRequest $request) => $request['framework'] === 'bab' && $request['source'] === null);
});

test('someone outside the workspace cannot remix', function (string $route, array $parameters) {
    Http::fake();

    $this->actingAs(workspaceOutsider($this->workspace))
        ->postJson(route($route, $parameters), ['url' => 'https://x.com/a/status/1', ...$this->draft])
        ->assertForbidden();

    Http::assertNothingSent();
})->with([
    'read a link' => ['app.create.remix.source', []],
    'suggest angles' => ['app.create.remix.angles', ['brand' => '0193a4b2-0000-7000-8000-000000000001']],
    'write a draft' => ['app.create.remix.drafts', ['brand' => '0193a4b2-0000-7000-8000-000000000001']],
]);

test('an account without app access cannot use AI here', function () {
    Http::fake();
    Gate::before(fn (User $user, string $ability): ?AuthResponse => $ability === 'useAi' ? AuthResponse::deny('Subscribe to use AI.') : null);

    $this->actingAs($this->admin)
        ->postJson(route('app.create.remix.drafts', $this->brandId), $this->draft)
        ->assertPaymentRequired();

    Http::assertNothingSent();
});
