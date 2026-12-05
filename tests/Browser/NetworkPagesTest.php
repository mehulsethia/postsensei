<?php

declare(strict_types=1);

/**
 * The social network pages at `/channels` and `/channels/{network}`: reached from the landing
 * page's menu and from the networks page, each one showing what PostSensei publishes there.
 */
test('the header menu lists every network and opens its page', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('app.home'));
    waitFor($page, '@landing-networks-menu');

    $page->click('@landing-networks-menu');
    waitFor($page, '@landing-networks-menu-linkedin');
    $page->click('@landing-networks-menu-linkedin');

    waitFor($page, '@network-page');
    $page->assertPathIs(route('networks.show', 'linkedin', absolute: false))
        ->assertSeeIn('@network-formats', 'Document')
        ->assertMissing('@network-analytics')
        ->assertPresent('@network-repurpose')
        ->assertDontSee('TryPost')
        ->assertNoJavaScriptErrors();
});

test('a network with analytics shows them, and the networks page links to it', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('networks.index'));
    waitFor($page, '@networks-card-x');
    $page->assertCount('[data-testid^="networks-card-"]', 13);

    $page->click('@networks-card-x');
    waitFor($page, '@network-page');

    $page->assertPathIs(route('networks.show', 'x', absolute: false))
        ->assertPresent('@network-analytics')
        ->assertMissing('@network-repurpose')
        ->assertDontSee('TryPost')
        ->assertNoJavaScriptErrors();
});
