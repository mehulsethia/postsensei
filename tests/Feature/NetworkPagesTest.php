<?php

declare(strict_types=1);

use App\Enums\Landing\NetworkPage;
use App\Models\User;

test('the networks page is public, for guests and signed-in users', function () {
    config(['trypost.landing.enabled' => true]);

    $this->get(route('networks.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('networks/Index')->has('sourceCodeUrl')->has('docsUrl'));

    $this->actingAs(User::factory()->create())
        ->get(route('networks.index'))
        ->assertOk();
});

test('every network has its page', function (NetworkPage $network) {
    config(['trypost.landing.enabled' => true]);

    $this->get(route('networks.show', $network))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('networks/Show')
            ->where('network', $network->value));
})->with(NetworkPage::cases());

test('a network without a page is not found', function () {
    config(['trypost.landing.enabled' => true]);

    $this->get(route('networks.show', 'myspace'))->assertNotFound();
});

test('an install without the landing page has no network pages either', function () {
    config(['trypost.landing.enabled' => false]);

    $this->get(route('networks.index'))->assertRedirect(route('login'));
    $this->get(route('networks.show', NetworkPage::LinkedIn))->assertRedirect(route('login'));
});

test('the network pages copy covers exactly the networks with a page', function () {
    $copy = file_get_contents(resource_path('js/lib/networks.ts'));

    preg_match_all("/^\s+slug: '([a-z0-9-]+)',$/m", $copy, $matches);

    expect($matches[1])->toEqualCanonicalizing(array_column(NetworkPage::cases(), 'value'));
});

test('networks switched off are shared as coming soon', function () {
    config([
        'trypost.landing.enabled' => true,
        'trypost.self_hosted' => false,
        'trypost.platforms.x.enabled' => false,
        'trypost.platforms.linkedin-page.enabled' => false,
    ]);

    $this->get(route('networks.show', NetworkPage::X))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('comingSoonPlatforms', fn ($platforms): bool => collect($platforms)->contains('x')
                && collect($platforms)->contains('linkedin-page')
                && ! collect($platforms)->contains('linkedin')));
});

test('a self-hosted install never shows a network as coming soon', function () {
    config([
        'trypost.landing.enabled' => true,
        'trypost.self_hosted' => true,
        'trypost.platforms.x.enabled' => false,
    ]);

    $this->get(route('networks.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('comingSoonPlatforms', []));
});

test('google business profile is never announced and has no page', function () {
    config([
        'trypost.landing.enabled' => true,
        'trypost.self_hosted' => false,
        'trypost.platforms.google_business.enabled' => false,
    ]);

    $this->get(route('networks.show', 'google-business-profile'))->assertNotFound();

    $this->get(route('networks.index'))
        ->assertInertia(fn ($page) => $page->where('comingSoonPlatforms', fn ($platforms): bool => ! collect($platforms)->contains('google_business')));
});
