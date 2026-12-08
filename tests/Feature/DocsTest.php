<?php

declare(strict_types=1);

use App\Support\Docs\MediaLimits;
use Illuminate\Support\Uri;

function docsUrl(string $page = ''): string
{
    return rtrim((string) config('docs.url'), '/').'/'.ltrim($page, '/');
}

test('every page in the docs navigation renders on the docs host', function () {
    $pages = collect((array) config('docs.navigation'))->flatMap(fn (array $group): array => array_keys($group));

    expect($pages)->not->toBeEmpty();

    foreach ($pages as $page) {
        $this->get(docsUrl((string) $page))
            ->assertOk()
            ->assertSee('PostSensei')
            ->assertDontSee('TryPost');
    }
});

test('the pages name the address of the app serving them', function (string $page, string $expected) {
    config(['app.url' => 'https://app.example.com/']);

    $this->get(docsUrl($page))
        ->assertOk()
        ->assertSee($expected, false)
        ->assertDontSee('app-url', false)
        ->assertDontSee('//postsensei.test', false);
})->with([
    ['getting-started', 'href="https://app.example.com">PostSensei</a>'],
    ['ai/introduction', 'https://app.example.com/mcp'],
]);

test('an unknown page is not found', function () {
    $this->get(docsUrl('nowhere'))->assertNotFound();
});

test('the media page carries every anchor the app links to, read from the app rules', function () {
    $response = $this->get(docsUrl('knowledge-base/media'))->assertOk();

    foreach (array_keys(MediaLimits::sections()) as $anchor) {
        $response->assertSee("id=\"{$anchor}\"", false);
    }

    $response->assertSee('Post (LinkedIn Page)');
});

test('each network guide the app links to exists', function (string $slug) {
    $this->get(docsUrl("platforms/{$slug}"))->assertOk();
})->with(['instagram', 'facebook', 'threads', 'x-twitter', 'linkedin', 'tiktok', 'youtube', 'pinterest', 'bluesky', 'mastodon', 'discord', 'telegram']);

test('the docs host never serves the app', function () {
    expect(Uri::of(docsUrl())->host())->toBe('docs.postsensei.test');

    $this->get(docsUrl('home'))->assertOk()->assertSee('Home');
    $this->get(docsUrl('login'))->assertNotFound();
});
