<?php

declare(strict_types=1);

use App\Models\User;

test('the pricing page is public, for guests and signed-in users', function () {
    config(['trypost.landing.enabled' => true]);

    $this->get(route('pricing'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Pricing')->has('sourceCodeUrl'));

    $this->actingAs(User::factory()->create())
        ->get(route('pricing'))
        ->assertOk();
});

test('an install without the landing page has no pricing page either', function () {
    config(['trypost.landing.enabled' => false]);

    $this->get(route('pricing'))->assertRedirect(route('login'));
});
