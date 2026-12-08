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
        ->assertAttribute('@landing-get-started-hero', 'href', route('register', ['offer' => 'ft7d'], absolute: false))
        ->assertAttribute('@landing-get-started-header', 'href', route('register', ['offer' => 'ft7d'], absolute: false))
        ->assertSeeIn('@landing-get-started-header', 'Start for $0')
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

test('a feature point opens when picked, and the story stage shows its mock', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('app.home'));
    waitFor($page, '@landing-calendar-point-2');

    $page->click('@landing-calendar-point-2-toggle');
    waitForState($page, '@landing-calendar-point-2-toggle', "element.getAttribute('aria-expanded') === 'true'");
    waitForText($page, '@landing-story-stage', 'Publish');
    waitForText($page, '@landing-story-stage', 'Inbox');
    $page->assertNoJavaScriptErrors();
});

test('the hero headline cycles through the AI agents that work with PostSensei', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('app.home'));
    waitForText($page, '@landing-hero-agent-name', 'AI agents');
    waitForText($page, '@landing-hero-agent-name', 'Claude');
    waitForText($page, '@landing-hero-agent-name', 'ChatGPT');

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

test('every agent the hero names shows a visible logo', function (string $name) {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('app.home'));
    waitFor($page, '@landing-hero-agent');

    // The headline keeps rotating, so the name and its painted logo must hold at the same moment.
    $nameJson = json_encode($name);
    $painted = <<<JS
        (() => {
            const agent = document.querySelector('[data-testid="landing-hero-agent"]');
            const label = agent?.querySelector('[data-testid="landing-hero-agent-name"]');
            if (!label || label.textContent.trim() !== {$nameJson} || agent.getAnimations({ subtree: true }).length > 0) return false;
            const svg = agent.querySelector('svg');
            if (!svg) return false;
            return [...svg.querySelectorAll('path, circle, rect, ellipse, polygon')].some((shape) => {
                if (shape.closest('mask, defs, clipPath')) return false;
                const style = getComputedStyle(shape);
                const visible = (paint) => paint !== 'none' && paint !== 'rgb(255, 255, 255)';
                return (visible(style.fill) || visible(style.stroke)) && shape.getBBox().width > 0;
            });
        })()
        JS;

    waitForCondition($page, $painted, seconds: 40);
    $page->assertNoJavaScriptErrors();
})->with(['AI agents', 'Claude', 'ChatGPT', 'OpenClaw', 'Paperclip', 'Cursor', 'Gemini', 'Grok']);
