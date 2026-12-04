<?php

declare(strict_types=1);

/**
 * The public landing page at `/`: what a guest sees before signing up.
 */
test('a guest sees the landing page, its ways in and the source code link in the footer only', function () {
    config(['trypost.landing.enabled' => true, 'trypost.source_code_url' => 'https://github.com/example/postsensei']);

    $page = visit(route('app.home'));
    waitFor($page, '@landing-hero');

    $page->assertAttribute('@landing-source-footer', 'href', 'https://github.com/example/postsensei')
        ->assertMissing('@landing-source-header')
        ->assertAttribute('@landing-get-started-hero', 'href', route('register', absolute: false))
        ->assertAttribute('@landing-login', 'href', route('login', absolute: false))
        ->assertPresent('@landing-agent-demo')
        ->assertPresent('@landing-networks')
        ->assertDontSee('TryPost')
        ->assertNoJavaScriptErrors();
});

test('a question on the landing page opens its answer in place', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('app.home'));
    waitFor($page, '@landing-faq-entry-0');

    $page->assertScript("document.querySelector('[data-testid=\"landing-faq-entry-0\"]').open", false);
    $page->click('@landing-faq-question-0');

    waitForState($page, '@landing-faq-entry-0', 'element.open === true');
    $page->assertNoJavaScriptErrors();
});

test('the hero demo plays: your AI schedules the week on the calendar', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('app.home'));
    waitFor($page, '@landing-agent-demo');

    waitForText($page, '@landing-agent-demo', 'Week scheduled.');
    $page->assertNoJavaScriptErrors();
});

test('a feature point opens when picked, and its mock follows', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('app.home'));
    waitFor($page, '@landing-calendar-point-2');

    $page->click('@landing-calendar-point-2-toggle');
    waitForState($page, '@landing-calendar-point-2-toggle', "element.getAttribute('aria-expanded') === 'true'");
    waitForText($page, '#publish', 'Inbox');
    $page->assertNoJavaScriptErrors();
});

test('the hero headline cycles through the AI agents that work with PostSensei', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('app.home'));
    waitForText($page, '@landing-hero-agent', 'AI agents');
    waitForText($page, '@landing-hero-agent', 'Claude');
    waitForText($page, '@landing-hero-agent', 'ChatGPT');

    $page->assertNoJavaScriptErrors();
});

test('the pricing page switches its prices between monthly and yearly', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('app.home'));
    waitFor($page, '@landing-pricing-link');
    $page->click('@landing-pricing-link');

    waitFor($page, '@pricing-page');
    waitForText($page, '@pricing-price-socials', '$19');
    waitForText($page, '@pricing-price-workspaces', '$99');

    $page->click('@pricing-interval-yearly');

    waitForText($page, '@pricing-price-socials', '$15.83');
    waitForText($page, '@pricing-price-workspaces', '$82.50');
    $page->assertDontSee('TryPost')->assertNoJavaScriptErrors();
});
