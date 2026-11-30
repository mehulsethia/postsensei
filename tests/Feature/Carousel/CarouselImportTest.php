<?php

declare(strict_types=1);

use App\Enums\Carousel\ThreadSource;
use App\Models\Media;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Carousel\ImportedThread;
use App\Support\Carousel\Slide;
use App\Support\Carousel\ThreadPost;
use App\Support\Carousel\ThreadSlides;
use App\Support\Carousel\ThreadUrl;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();

    $this->user = User::factory()->create(['name' => 'Mehul Sethia']);
    $this->workspace = Workspace::factory()->create(['user_id' => $this->user->id]);
    $this->workspace->members()->attach($this->user->id, membershipPivot('admin'));
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
});

/**
 * An FxEmbed thread response: the author's posts, plus any posts by someone else.
 *
 * @param  list<string>  $posts
 * @param  list<string>  $others
 * @return array<string, mixed>
 */
function fxThread(array $posts, array $others = []): array
{
    $author = ['id' => '745273', 'screen_name' => 'naval', 'name' => 'Naval'];
    $thread = array_map(fn (string $text): array => ['text' => $text, 'author' => $author], $posts);

    foreach ($others as $text) {
        $thread[] = ['text' => $text, 'author' => ['id' => '1', 'screen_name' => 'someone', 'name' => 'Someone']];
    }

    return ['code' => 200, 'status' => ['id' => '1002103360646823936', 'text' => $posts[0], 'author' => $author], 'thread' => $thread];
}

function fxThreadUrl(string $id = '1002103360646823936'): string
{
    return config('trypost.platforms.x.thread_reader')."/2/thread/{$id}";
}

describe('X', function () {
    test('imports the author\'s posts as slides, a closing slide crediting them and the caption', function () {
        Http::fake([fxThreadUrl() => Http::response(fxThread([
            'How to Get Rich (without getting lucky): 🧵',
            "2/ Seek wealth, not money or status.\nWealth is having assets that earn while you sleep.",
            'Understand that ethical wealth creation is possible. If you secretly despise wealth, it will elude you. https://t.co/abc123',
        ], others: ['Great thread!']))]);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://x.com/naval/status/1002103360646823936?s=20'])
            ->assertOk()
            ->assertJsonPath('thread.source', 'x')
            ->assertJsonPath('thread.author_name', 'Naval')
            ->assertJsonPath('thread.author_handle', 'naval')
            ->assertJsonPath('thread.post_count', 3)
            ->assertJsonPath('thread.url', config('trypost.platforms.x.web_app').'/naval/status/1002103360646823936')
            ->assertJsonPath('slides', [
                ['heading' => 'How to Get Rich (without getting lucky):', 'body' => '', 'image_id' => null, 'image_url' => null],
                ['heading' => 'Seek wealth, not money or status.', 'body' => 'Wealth is having assets that earn while you sleep.', 'image_id' => null, 'image_url' => null],
                ['heading' => 'Understand that ethical wealth creation is possible.', 'body' => 'If you secretly despise wealth, it will elude you.', 'image_id' => null, 'image_url' => null],
                ['heading' => 'Follow Naval for more', 'body' => '@naval on X', 'image_id' => null, 'image_url' => null],
            ])
            ->assertJsonPath('notice', null)
            ->assertJsonMissing(['Great thread!']);

        Http::assertSent(fn (Request $request): bool => $request->url() === fxThreadUrl());
    });

    test('accepts twitter.com, mobile and FxEmbed links, and only sends the post id', function (string $link) {
        Http::fake([fxThreadUrl('20') => Http::response(fxThread(['just setting up my twttr']))]);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => $link])
            ->assertOk()
            ->assertJsonCount(2, 'slides');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === fxThreadUrl('20'));
    })->with([
        'https://twitter.com/jack/status/20',
        'mobile.twitter.com/jack/status/20',
        'https://www.x.com/jack/status/20/photo/1',
        'https://fxtwitter.com/jack/status/20',
    ]);

    test('leaves out posts past the slide limit and says so', function () {
        $posts = array_map(fn (int $index): string => "Point number {$index}.", range(1, 20));
        Http::fake([fxThreadUrl() => Http::response(fxThread($posts))]);

        $response = $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://x.com/naval/status/1002103360646823936'])
            ->assertOk()
            ->assertJsonCount(Slide::MAX_SLIDES, 'slides')
            ->assertJsonPath('thread.post_count', 20);

        expect($response->json('notice'))->toContain('6 posts past the 15-slide limit left out')
            ->and($response->json('slides.13.heading'))->toBe('Point number 14.')
            ->and($response->json('caption'))->toContain('Point number 20.');
    });

    test('says a missing or private post was not found', function (int $status) {
        Http::fake([fxThreadUrl() => Http::response(['code' => $status, 'message' => 'NOT_FOUND'], $status)]);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://x.com/naval/status/1002103360646823936'])
            ->assertUnprocessable()
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, "Couldn't find that post"));
    })->with([404, 400]);

    test('says the network could not be reached when the reader fails', function () {
        Http::fake([fxThreadUrl() => Http::response('', 503)]);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://x.com/naval/status/1002103360646823936'])
            ->assertUnprocessable()
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, "Couldn't reach the network"));
    });
});

test('refuses a link that is not a post on X or Threads, without any request', function (string $link) {
    Http::fake();

    $this->actingAs($this->user)
        ->postJson(route('app.create.carousels.import'), ['url' => $link])
        ->assertUnprocessable()
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'Paste a link to a post on X'));

    Http::assertNothingSent();
})->with([
    'https://example.com/naval/status/1',
    'https://x.com/naval',
    'https://x.com/naval/status/not-a-number',
    'http://127.0.0.1/naval/status/1',
    'https://www.linkedin.com/posts/abc',
    'https://www.threads.com/@mehul',
]);

test('needs a link', function () {
    $this->actingAs($this->user)
        ->postJson(route('app.create.carousels.import'), ['url' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['url' => 'Paste a link to a post on X or Threads.']);
});

describe('Threads', function () {
    beforeEach(function () {
        $this->api = config('trypost.platforms.threads.graph_api');
    });

    test('only reads a thread of a connected Threads channel', function () {
        Http::fake();
        SocialAccount::factory()->threads()->create(['username' => 'mehul']);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://www.threads.com/@mehul/post/DAbCdEf123'])
            ->assertUnprocessable()
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'Connect @mehul as a Threads channel'));

        Http::assertNotSent(fn (Request $request): bool => str_starts_with($request->url(), "{$this->api}/me/threads"));
    });

    test('finds the post by its code and follows the channel\'s own replies, in order', function () {
        SocialAccount::factory()->threads()->create([
            'workspace_id' => $this->workspace->id,
            'username' => 'mehul',
            'display_name' => 'Mehul Sethia',
            'avatar_url' => 'avatars/mehul.jpg',
        ]);
        Storage::put('avatars/mehul.jpg', carouselTestJpeg());

        Http::fake([
            "{$this->api}/me/threads*" => Http::response(['data' => [
                ['id' => '9', 'shortcode' => 'Other1', 'text' => 'Another post'],
                ['id' => '10', 'shortcode' => 'DAbCdEf123', 'permalink' => 'https://www.threads.com/@mehul/post/DAbCdEf123', 'text' => 'Three lessons from shipping weekly'],
            ]]),
            "{$this->api}/10/conversation*" => Http::response(['data' => [
                ['id' => '13', 'username' => 'mehul', 'text' => 'Third: write it down.', 'timestamp' => '2026-11-20T10:03:00+0000', 'replied_to' => ['id' => '12']],
                ['id' => '11', 'username' => 'mehul', 'text' => 'First: ship small.', 'timestamp' => '2026-11-20T10:01:00+0000', 'replied_to' => ['id' => '10']],
                ['id' => '20', 'username' => 'fan', 'text' => 'Love this', 'timestamp' => '2026-11-20T10:01:30+0000', 'replied_to' => ['id' => '10']],
                ['id' => '12', 'username' => 'mehul', 'text' => 'Second: ask for feedback.', 'timestamp' => '2026-11-20T10:02:00+0000', 'replied_to' => ['id' => '11']],
                ['id' => '21', 'username' => 'mehul', 'text' => 'Thanks!', 'timestamp' => '2026-11-20T11:00:00+0000', 'replied_to' => ['id' => '20']],
            ], 'paging' => ['next' => 'https://attacker.test/next']]),
        ]);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://www.threads.net/@Mehul/post/DAbCdEf123'])
            ->assertOk()
            ->assertJsonPath('thread.source', 'threads')
            ->assertJsonPath('thread.author_name', 'Mehul Sethia')
            ->assertJsonPath('thread.post_count', 4)
            ->assertJsonPath('caption', "Three lessons from shipping weekly\n\nFirst: ship small.\n\nSecond: ask for feedback.\n\nThird: write it down.")
            ->assertJsonPath('slides.4', ['heading' => 'Follow Mehul Sethia for more', 'body' => '@mehul on Threads', 'image_id' => null, 'image_url' => null])
            ->assertJsonPath('thread.author_avatar_id', Media::query()->where('original_filename', 'thread-author.jpeg')->value('id'))
            ->assertJsonPath('thread.author_avatar_id', fn (?string $id): bool => filled($id));

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'attacker.test'));
    });

    test('says when the post is not among the channel\'s recent posts', function () {
        SocialAccount::factory()->threads()->create(['workspace_id' => $this->workspace->id, 'username' => 'mehul']);
        Http::fake(["{$this->api}/me/threads*" => Http::response(['data' => [['id' => '9', 'shortcode' => 'Other1', 'text' => 'Another post']]])]);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://www.threads.com/@mehul/post/DAbCdEf123'])
            ->assertUnprocessable()
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, "thread's first post"));
    });
});

test('a rendered carousel can credit the author of an imported thread', function () {
    $renderer = fakeCarouselRenderer();

    $this->actingAs($this->user)
        ->postJson(route('app.create.carousels.render'), [
            'format' => 'pdf',
            'slides' => carouselSlides(2),
            'author_name' => 'Naval',
            'author_handle' => '@naval',
        ])
        ->assertOk();

    $this->actingAs($this->user)
        ->postJson(route('app.create.carousels.render'), ['format' => 'pdf', 'slides' => carouselSlides(2)])
        ->assertOk();

    expect($renderer->calls[0]['design']->theme)->authorName->toBe('Naval')->authorHandle->toBe('@naval')->showAuthor->toBeTrue()
        ->and($renderer->calls[1]['design']->theme->authorName)->toBe('Mehul Sethia');
});

describe('slides from a thread', function () {
    test('drop thread numbering and keep the writer\'s paragraphs', function (string $post, string $clean) {
        expect(ThreadSlides::clean($post))->toBe($clean);
    })->with([
        ['1/ Start here', 'Start here'],
        ['(2/9) Second point', 'Second point'],
        ['Last point 9/9', 'Last point'],
        ['🧵 A thread on hiring', 'A thread on hiring'],
        ['Read this 👇', 'Read this'],
        ["One\n\n\n\nTwo", "One\n\nTwo"],
        ['24/7 support matters', '24/7 support matters'],
    ]);

    test('cut a long heading at a word and carry the rest into the body', function () {
        $post = str_repeat('word ', 60);
        $slides = ThreadSlides::from(new ImportedThread(ThreadSource::X, 'Naval', 'naval', '', [new ThreadPost($post)]));
        $first = $slides->slides[0];

        expect(mb_strlen($first->heading))->toBeLessThanOrEqual(Slide::HEADING_MAX)
            ->and($first->heading)->toEndWith('…')
            ->and($first->body)->toStartWith('…word');
    });

    test('shorten a body past its limit at a sentence and count it', function () {
        $post = "Heading line\n".str_repeat('A full sentence here. ', 60);
        $slides = ThreadSlides::from(new ImportedThread(ThreadSource::X, 'Naval', 'naval', '', [new ThreadPost($post)]));

        expect(mb_strlen($slides->slides[0]->body))->toBeLessThanOrEqual(Slide::BODY_MAX)
            ->and($slides->slides[0]->body)->toEndWith('here. …')
            ->and($slides->notice())->toBe('1 long post shortened. Edit the slides to keep what matters.');
    });
});

test('a link names the network, the handle and the post', function (string $link, ThreadSource $source, string $handle, string $id) {
    $parsed = ThreadUrl::parse($link);

    expect($parsed)->source->toBe($source)->handle->toBe($handle)->postId->toBe($id);
})->with([
    ['https://x.com/naval/status/1002103360646823936', ThreadSource::X, 'naval', '1002103360646823936'],
    ['twitter.com/jack/status/20?s=46', ThreadSource::X, 'jack', '20'],
    ['https://www.threads.com/@mehul.s/post/DAbCdEf123', ThreadSource::Threads, 'mehul.s', 'DAbCdEf123'],
    ['https://threads.net/@mehul/post/DAbCdEf123?xmt=1', ThreadSource::Threads, 'mehul', 'DAbCdEf123'],
]);

describe('photos', function () {
    test("an X post's first photo is copied into an upload and drawn on its slide", function () {
        fakePublicDns();
        $author = ['id' => '745273', 'screen_name' => 'naval', 'name' => 'Naval'];
        Http::fake([
            fxThreadUrl() => Http::response([
                'status' => ['author' => $author],
                'thread' => [
                    ['text' => 'A chart worth a thousand words.', 'author' => $author, 'media' => ['photos' => [['url' => 'https://pbs.twimg.com/media/chart.jpg'], ['url' => 'https://pbs.twimg.com/media/second.jpg']]]],
                    ['text' => 'No photo here.', 'author' => $author],
                    ['text' => '', 'author' => $author, 'media' => ['photos' => [['url' => 'https://pbs.twimg.com/media/alone.jpg']]]],
                ],
            ]),
            'https://pbs.twimg.com/media/chart.jpg' => Http::response(carouselTestJpeg(), 200, ['Content-Type' => 'image/jpeg']),
            'https://pbs.twimg.com/media/alone.jpg' => Http::response(carouselTestJpeg(), 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://x.com/naval/status/1002103360646823936'])
            ->assertOk()
            ->assertJsonCount(3, 'slides');

        $photos = Media::query()->where('meta->source', 'carousel_photo')->get();

        expect($photos)->toHaveCount(2)
            ->and($photos->pluck('mediable_id')->unique()->all())->toBe([$this->workspace->id])
            ->and($response->json('slides.0.image_id'))->toBe($photos->firstWhere('original_filename', 'thread-photo-1.jpeg')->id)
            ->and($response->json('slides.0.image_url'))->not->toBeNull()
            ->and($response->json('slides.1.image_id'))->toBe($photos->firstWhere('original_filename', 'thread-photo-3.jpeg')->id)
            ->and($response->json('slides.2.heading'))->toBe('Follow Naval for more');

        Http::assertNotSent(fn (Request $request): bool => $request->url() === 'https://pbs.twimg.com/media/second.jpg');
    });

    test("the X author's profile photo is copied at 400 × 400 with their verified badge", function () {
        fakePublicDns();
        $author = ['id' => '745273', 'screen_name' => 'naval', 'name' => 'Naval', 'avatar_url' => 'https://pbs.twimg.com/profile_images/1/naval_200x200.jpg', 'verification' => ['verified' => true]];
        Http::fake([
            fxThreadUrl() => Http::response(['status' => ['author' => $author], 'thread' => [['text' => 'Seek wealth.', 'author' => $author]]]),
            'https://pbs.twimg.com/profile_images/1/naval_400x400.jpg' => Http::response(carouselTestJpeg(), 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://x.com/naval/status/1002103360646823936'])
            ->assertOk()
            ->assertJsonPath('thread.author_verified', true);

        $avatar = Media::query()->where('original_filename', 'thread-author.jpeg')->sole();

        expect($avatar->mediable_id)->toBe($this->workspace->id)
            ->and($response->json('thread.author_avatar_id'))->toBe($avatar->id)
            ->and($response->json('thread.author_avatar_url'))->toBe($avatar->url);
    });

    test('an X author without a photo, or one on another host, keeps the initials', function (array $author) {
        fakePublicDns();
        $author = ['id' => '745273', 'screen_name' => 'naval', 'name' => 'Naval', ...$author];
        Http::fake([fxThreadUrl() => Http::response(['status' => ['author' => $author], 'thread' => [['text' => 'Seek wealth.', 'author' => $author]]])]);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://x.com/naval/status/1002103360646823936'])
            ->assertOk()
            ->assertJsonPath('thread.author_avatar_id', null)
            ->assertJsonPath('thread.author_avatar_url', null)
            ->assertJsonPath('thread.author_verified', false);

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'attacker.test'));
    })->with([
        'no photo' => [[]],
        'another host' => [['avatar_url' => 'https://attacker.test/me_200x200.jpg']],
    ]);

    test('a photo on another host, or that is not an image, is never kept', function () {
        fakePublicDns();
        $author = ['id' => '745273', 'screen_name' => 'naval', 'name' => 'Naval'];
        Http::fake([
            fxThreadUrl() => Http::response([
                'status' => ['author' => $author],
                'thread' => [
                    ['text' => 'One.', 'author' => $author, 'media' => ['photos' => [['url' => 'https://attacker.test/x.jpg']]]],
                    ['text' => 'Two.', 'author' => $author, 'media' => ['photos' => [['url' => 'http://pbs.twimg.com/media/plain.jpg']]]],
                    ['text' => 'Three.', 'author' => $author, 'media' => ['photos' => [['url' => 'https://pbs.twimg.com/media/page.jpg']]]],
                ],
            ]),
            'https://pbs.twimg.com/media/page.jpg' => Http::response('<html>not an image</html>', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://x.com/naval/status/1002103360646823936'])
            ->assertOk()
            ->assertJsonPath('slides.0.image_id', null)
            ->assertJsonPath('slides.1.image_id', null)
            ->assertJsonPath('slides.2.image_id', null);

        expect(Media::query()->where('meta->source', 'carousel_photo')->count())->toBe(0);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'attacker.test') || str_starts_with($request->url(), 'http://'));
    });

    test('a Threads post photo, or the first photo of a carousel post, comes along', function () {
        fakePublicDns();
        $api = config('trypost.platforms.threads.graph_api');
        SocialAccount::factory()->threads()->create(['workspace_id' => $this->workspace->id, 'username' => 'mehul']);
        Http::fake([
            "{$api}/me/threads*" => Http::response(['data' => [
                ['id' => '10', 'shortcode' => 'DAbCdEf123', 'text' => 'Look at this', 'media_type' => 'IMAGE', 'media_url' => 'https://scontent-lhr8-1.cdninstagram.com/a.jpg'],
            ]]),
            "{$api}/10/conversation*" => Http::response(['data' => [
                ['id' => '11', 'username' => 'mehul', 'text' => 'And these', 'timestamp' => '2026-11-20T10:01:00+0000', 'replied_to' => ['id' => '10'], 'media_type' => 'CAROUSEL_ALBUM', 'children' => ['data' => [
                    ['media_type' => 'VIDEO', 'media_url' => 'https://scontent-lhr8-1.cdninstagram.com/v.mp4'],
                    ['media_type' => 'IMAGE', 'media_url' => 'https://scontent-lhr8-1.cdninstagram.com/b.jpg'],
                ]]],
            ]]),
            'https://scontent-lhr8-1.cdninstagram.com/*' => fn () => Http::response(carouselTestJpeg(), 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.import'), ['url' => 'https://www.threads.com/@mehul/post/DAbCdEf123'])
            ->assertOk();

        expect($response->json('slides.0.image_id'))->not->toBeNull()
            ->and($response->json('slides.1.image_id'))->not->toBeNull();
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://scontent-lhr8-1.cdninstagram.com/b.jpg');
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), 'v.mp4'));
    });
});
