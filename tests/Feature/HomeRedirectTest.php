<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia;

test('home shows the landing page to guests, with the public source code link', function () {
    config(['trypost.landing.enabled' => true, 'trypost.source_code_url' => 'https://github.com/example/postsensei']);

    $this->get(route('app.home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Landing')
            ->where('sourceCodeUrl', 'https://github.com/example/postsensei')
            ->where('docsUrl', config('docs.url')));
});

test('home sends guests to log in when the landing page is turned off', function () {
    config(['trypost.landing.enabled' => false]);

    $this->get(route('app.home'))->assertRedirect(route('login'));
});

test('home redirects to the Home page for authenticated users', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('app.home'));

    $response->assertRedirect(route('app.dashboard'));
});
