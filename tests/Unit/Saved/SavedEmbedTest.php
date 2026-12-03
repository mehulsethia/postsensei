<?php

declare(strict_types=1);

use App\Enums\Intelligence\SourceNetwork;
use App\Support\Saved\SavedEmbed;

test('each network\'s post link becomes its official embed', function (SourceNetwork $network, string $link, string $embed) {
    expect(SavedEmbed::url($network, $link))->toBe($embed);
})->with([
    'x status' => [SourceNetwork::X, 'https://x.com/jack/status/20?s=20', 'https://platform.twitter.com/embed/Tweet.html?id=20&dnt=true'],
    'twitter status' => [SourceNetwork::X, 'https://twitter.com/jack/status/20', 'https://platform.twitter.com/embed/Tweet.html?id=20&dnt=true'],
    'linkedin activity' => [SourceNetwork::LinkedIn, 'https://www.linkedin.com/feed/update/urn:li:activity:7512916737323917312/', 'https://www.linkedin.com/embed/feed/update/urn:li:activity:7512916737323917312'],
    'linkedin share' => [SourceNetwork::LinkedIn, 'https://www.linkedin.com/feed/update/urn:li:share:7512916737323917312', 'https://www.linkedin.com/embed/feed/update/urn:li:share:7512916737323917312'],
    'linkedin post slug' => [SourceNetwork::LinkedIn, 'https://www.linkedin.com/posts/justinwelsh_some-title-activity-7495355052656635904-AbCd?utm_source=share', 'https://www.linkedin.com/embed/feed/update/urn:li:activity:7495355052656635904'],
    'instagram post' => [SourceNetwork::Instagram, 'https://www.instagram.com/p/DgdXP7MBPFz/?img_index=1', 'https://www.instagram.com/p/DgdXP7MBPFz/embed/captioned/'],
    'instagram reel' => [SourceNetwork::Instagram, 'https://www.instagram.com/reel/DgdXP7MBPFz/', 'https://www.instagram.com/p/DgdXP7MBPFz/embed/captioned/'],
    'instagram reel under a profile' => [SourceNetwork::Instagram, 'https://www.instagram.com/instagram/reel/DgdXP7MBPFz/', 'https://www.instagram.com/p/DgdXP7MBPFz/embed/captioned/'],
    'threads post' => [SourceNetwork::Threads, 'https://www.threads.com/@nick_saraev/post/DgP6uYNExOT', 'https://www.threads.com/@nick_saraev/post/DgP6uYNExOT/embed'],
    'threads.net post' => [SourceNetwork::Threads, 'https://www.threads.net/@kush.daga/post/DfZ2Y47jli6?xmt=1', 'https://www.threads.com/@kush.daga/post/DfZ2Y47jli6/embed'],
    'youtube watch' => [SourceNetwork::YouTube, 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    'youtube short' => [SourceNetwork::YouTube, 'https://youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    'youtu.be' => [SourceNetwork::YouTube, 'https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
]);

test('a link that is not a post of its network has no embed', function (SourceNetwork $network, string $link) {
    expect(SavedEmbed::url($network, $link))->toBeNull();
})->with([
    'x profile' => [SourceNetwork::X, 'https://x.com/jack'],
    'x status on another host' => [SourceNetwork::X, 'https://evil.example/jack/status/20'],
    'linkedin profile' => [SourceNetwork::LinkedIn, 'https://www.linkedin.com/in/someone/'],
    'linkedin urn on another host' => [SourceNetwork::LinkedIn, 'https://evil.example/feed/update/urn:li:activity:7512916737323917312'],
    'instagram profile' => [SourceNetwork::Instagram, 'https://www.instagram.com/instagram/'],
    'threads profile' => [SourceNetwork::Threads, 'https://www.threads.com/@nick_saraev'],
    'youtube channel' => [SourceNetwork::YouTube, 'https://www.youtube.com/@channel'],
    'a network without embeds' => [SourceNetwork::TikTok, 'https://www.tiktok.com/@scout2015/video/6718335390845095173'],
    'a web page' => [SourceNetwork::Web, 'https://example.com/article'],
    'pasted text' => [SourceNetwork::Manual, ''],
    'not a link' => [SourceNetwork::X, 'just some words'],
]);

test('the embed host comes from the config', function () {
    config()->set('trypost.saved.embeds.x', 'https://embeds.example');

    expect(SavedEmbed::url(SourceNetwork::X, 'https://x.com/jack/status/20'))
        ->toBe('https://embeds.example/embed/Tweet.html?id=20&dnt=true');
});
