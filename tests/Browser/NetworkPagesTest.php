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
    $page->assertCount('[data-testid^="networks-card-"]', 12);

    $page->click('@networks-card-x');
    waitFor($page, '@network-page');

    $page->assertPathIs(route('networks.show', 'x', absolute: false))
        ->assertPresent('@network-analytics')
        ->assertMissing('@network-repurpose')
        ->assertDontSee('TryPost')
        ->assertNoJavaScriptErrors();
});

test('a network switched off is marked coming soon, and the FAQ lists it apart', function () {
    config([
        'trypost.landing.enabled' => true,
        'trypost.self_hosted' => false,
        'trypost.platforms.x.enabled' => false,
    ]);

    $page = visit(route('networks.show', 'x'));
    waitFor($page, '@network-coming-soon');

    $page->assertSeeIn('@network-coming-soon-note', 'does not publish to X (Twitter) yet');

    $page = visit(route('networks.index'));
    waitFor($page, '@networks-card-x');

    $page->assertPresent('[data-testid="networks-card-x"] [data-testid="coming-soon-pill"]')
        ->assertMissing('[data-testid="networks-card-linkedin"] [data-testid="coming-soon-pill"]');

    $page->click('@landing-faq-question-0');
    waitForText($page, '@landing-faq-entry-0', 'X is coming soon.');

    $page->assertNoJavaScriptErrors();
});
