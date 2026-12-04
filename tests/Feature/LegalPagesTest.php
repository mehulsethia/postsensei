<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Uri;

test('every legal page renders on the app host, for guests and signed-in users', function () {
    $pages = array_keys((array) config('legal.pages'));

    expect($pages)->toContain('terms', 'privacy', 'cookies', 'dpa', 'subprocessors', 'extension-privacy', 'extension-terms');

    foreach ($pages as $page) {
        $url = route('legal.show', ['page' => $page]);

        expect(Uri::of($url)->host())->toBe(Uri::of((string) config('app.url'))->host());

        $this->get($url)
            ->assertOk()
            ->assertSee('PostSensei')
            ->assertDontSee('TryPost');
    }

    $this->actingAs(User::factory()->create())
        ->get(route('legal.show', ['page' => 'privacy']))
        ->assertOk();
});

test('the legal index lists every legal page', function () {
    $response = $this->get(route('legal.show'))->assertOk();

    foreach (array_keys((array) config('legal.pages')) as $page) {
        $response->assertSee(route('legal.show', ['page' => $page]), false);
    }
});

test('an unknown legal page is not found', function () {
    $this->get(route('legal.show', ['page' => 'nowhere']))->assertNotFound();
});

test('an install that turns the legal pages off serves none of them', function () {
    config(['legal.enabled' => false]);

    $this->get(route('legal.show'))->assertNotFound();
    $this->get(route('legal.show', ['page' => 'terms']))->assertNotFound();
});

test('the legal pages are not on the docs host', function () {
    $this->get(rtrim((string) config('docs.url'), '/').'/legal/terms')->assertNotFound();
});
