<?php

declare(strict_types=1);

use App\Actions\Remix\ReadSourcePost;
use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Media\Type;
use App\Exceptions\Remix\SourcePostException;
use App\Models\Workspace;
use App\Support\Remix\SourceMedia;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->workspace = Workspace::factory()->create();
});

test('an X post is read through FxEmbed with its photos and video', function () {
    Http::fake([config('trypost.platforms.x.thread_reader').'/2/status/1901' => Http::response(['code' => 200, 'status' => [
        'id' => '1901',
        'url' => 'https://x.com/someone/status/1901',
        'text' => 'The best content frameworks: AIDA &amp; PAS.',
        'author' => ['name' => 'Some One', 'screen_name' => 'someone'],
        'media' => [
            'photos' => [['url' => 'https://pbs.twimg.com/media/a.jpg', 'altText' => 'A chart']],
            'videos' => [['url' => 'https://video.twimg.com/v.mp4', 'thumbnail_url' => 'https://pbs.twimg.com/t.jpg']],
        ],
    ]])]);

    $post = ReadSourcePost::execute($this->workspace, 'https://twitter.com/someone/status/1901?s=20');

    expect($post->network)->toBe(SourceNetwork::X)
        ->and($post->text)->toBe('The best content frameworks: AIDA & PAS.')
        ->and($post->authorName)->toBe('Some One')
        ->and($post->authorHandle)->toBe('someone')
        ->and(array_map(fn (SourceMedia $media): array => [$media->type, $media->url], $post->media))->toBe([
            [Type::Image, 'https://pbs.twimg.com/media/a.jpg'],
            [Type::Video, 'https://video.twimg.com/v.mp4'],
        ])
        ->and($post->mediaNotes())->toBe('1 image, 1 video. "A chart"');
});

test('a deleted or private X post asks for the text instead', function () {
    Http::fake([config('trypost.platforms.x.thread_reader').'/*' => Http::response(['code' => 404], 404)]);

    expect(fn () => ReadSourcePost::execute($this->workspace, 'https://x.com/someone/status/1'))
        ->toThrow(SourcePostException::class, 'Couldn\'t find that post');
});

test('a Bluesky post is read from the public AppView, a video by its poster', function () {
    $appview = config('trypost.platforms.bluesky.public_appview');
    Http::fake([
        "{$appview}/xrpc/com.atproto.identity.resolveHandle*" => Http::response(['did' => 'did:plc:abc']),
        "{$appview}/xrpc/app.bsky.feed.getPosts*" => Http::response(['posts' => [[
            'author' => ['handle' => 'someone.bsky.social', 'displayName' => 'Some One'],
            'record' => ['text' => 'Hello from Bluesky'],
            'embed' => ['$type' => 'app.bsky.embed.video#view', 'playlist' => 'https://video.bsky.app/x.m3u8', 'thumbnail' => 'https://video.bsky.app/thumb.jpg'],
        ]]]),
    ]);

    $post = ReadSourcePost::execute($this->workspace, 'https://bsky.app/profile/someone.bsky.social/post/3n2abc');

    expect($post->network)->toBe(SourceNetwork::Bluesky)
        ->and($post->text)->toBe('Hello from Bluesky')
        ->and($post->media[0]->url)->toBeNull()
        ->and($post->media[0]->posterUrl)->toBe('https://video.bsky.app/thumb.jpg');
    Http::assertSent(fn ($request) => str_contains(urldecode($request->url()), 'uris=at://did:plc:abc/app.bsky.feed.post/3n2abc'));
});

test('a Mastodon post is read from its own server, HTML turned into plain text', function () {
    fakePublicDns();
    Http::fake(['https://mastodon.social/api/v1/statuses/1234' => Http::response([
        'url' => 'https://mastodon.social/@someone/1234',
        'content' => '<p>First line<br>second line</p><p>New paragraph</p>',
        'account' => ['display_name' => 'Some One', 'acct' => 'someone'],
        'media_attachments' => [['type' => 'video', 'url' => 'https://files.mastodon.social/v.mp4', 'preview_url' => 'https://files.mastodon.social/p.jpg', 'description' => 'A clip']],
    ])]);

    $post = ReadSourcePost::execute($this->workspace, 'https://mastodon.social/@someone/1234');

    expect($post->network)->toBe(SourceNetwork::Mastodon)
        ->and($post->text)->toBe("First line\nsecond line\n\nNew paragraph")
        ->and($post->media[0]->type)->toBe(Type::Video);
});

test('a YouTube video is read through oEmbed, its cover standing in for the video', function () {
    Http::fake([config('trypost.platforms.youtube.oembed').'/oembed*' => Http::response([
        'title' => 'How I write every day',
        'author_name' => 'Some Channel',
        'thumbnail_url' => 'https://i.ytimg.com/vi/abc/hqdefault.jpg',
    ])]);

    $post = ReadSourcePost::execute($this->workspace, 'https://youtu.be/abc');

    expect($post->network)->toBe(SourceNetwork::YouTube)
        ->and($post->text)->toBe('How I write every day')
        ->and($post->media[0]->posterUrl)->toBe('https://i.ytimg.com/vi/abc/hqdefault.jpg');
});

test('a public LinkedIn post is read from its share tags, with the author from the title', function () {
    fakePublicDns();
    Http::fake(['https://www.linkedin.com/posts/*' => Http::response(<<<'HTML'
        <html><head>
        <title>Frameworks that work | Some One | 12 comments</title>
        <meta property="og:title" content="Frameworks that work | Some One | 12 comments">
        <meta property="og:description" content="Frameworks help, but only after you have something to say. Sign up for my newsletter.">
        <meta property="og:image" content="https://media.licdn.com/image.jpg">
        </head><body></body></html>
        HTML)]);

    $post = ReadSourcePost::execute($this->workspace, 'https://www.linkedin.com/posts/someone_frameworks-activity-1');

    expect($post->network)->toBe(SourceNetwork::LinkedIn)
        ->and($post->authorName)->toBe('Some One')
        ->and($post->text)->toBe('Frameworks help, but only after you have something to say. Sign up for my newsletter.')
        ->and($post->media[0]->url)->toBe('https://media.licdn.com/image.jpg');
});

test('a page behind a sign-in wall asks for the text or a screenshot', function () {
    fakePublicDns();
    Http::fake(['https://www.instagram.com/*' => Http::response('<html><head><meta property="og:title" content="Instagram"><meta property="og:description" content="Create an account or log in to Instagram"></head></html>')]);

    expect(fn () => ReadSourcePost::execute($this->workspace, 'https://www.instagram.com/p/abc/'))
        ->toThrow(SourcePostException::class, 'Instagram only shows this post to signed-in people');
});

test('a blog post is read with its title first', function () {
    fakePublicDns();
    Http::fake(['https://example.com/*' => Http::response('<html><head><title>How to sign up for anything</title><meta name="description" content="A short guide."></head></html>')]);

    $post = ReadSourcePost::execute($this->workspace, 'example.com/guide');

    expect($post->network)->toBe(SourceNetwork::Web)
        ->and($post->text)->toBe("How to sign up for anything\n\nA short guide.");
});

test('someone else\'s Threads post asks for the text, since Threads has no public read', function () {
    expect(fn () => ReadSourcePost::execute($this->workspace, 'https://www.threads.com/@someone/post/DAbc123'))
        ->toThrow(SourcePostException::class, 'Threads only shows this post to signed-in people');
});

test('text that is not a link is refused', function (string $url) {
    expect(fn () => ReadSourcePost::execute($this->workspace, $url))->toThrow(SourcePostException::class);
})->with(['not a link', 'localhost', 'javascript:alert(1)']);
