<?php

declare(strict_types=1);

/**
 * The AI agent pages at `/agents` and `/agents/{agent}`: reached from the landing page's menu,
 * searchable, and each one telling how to connect that agent to PostSensei.
 */
test('the header menu lists every agent and opens its page', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('app.home'));
    waitFor($page, '@landing-agents-menu');

    $page->click('@landing-agents-menu');
    waitFor($page, '@landing-agents-menu-openclaw');
    $page->click('@landing-agents-menu-openclaw');

    waitFor($page, '@agent-page');
    $page->assertPathIs(route('agents.show', 'openclaw', absolute: false))
        ->assertSeeIn('@agent-hero-title', 'Post to social media from OpenClaw.')
        ->assertSeeIn('@agent-setup-paste', route('mcp.trypost'))
        ->assertDontSee('TryPost')
        ->assertNoJavaScriptErrors();
});

test('searching the agents page narrows the cards, and clearing it brings them back', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('agents.index'));
    waitFor($page, '@agents-card-paperclip');

    $page->type('@agents-search', 'approvals');
    waitForGone($page, '@agents-card-openclaw');
    $page->assertPresent('@agents-card-paperclip');

    $page->type('@agents-search', 'nothing like this');
    waitFor($page, '@agents-empty');

    $page->click('@agents-clear-search');
    waitForCount($page, '[data-testid^="agents-card-"]', 9);
    $page->assertDontSee('TryPost')->assertNoJavaScriptErrors();
});

test('an agent set up through a settings form shows the MCP URL to paste, not a message', function () {
    config(['trypost.landing.enabled' => true]);

    $page = visit(route('agents.show', 'openbot'));
    waitFor($page, '@agent-setup-paste');

    $page->assertSeeIn('@agent-setup-paste', route('mcp.trypost'))
        ->assertDontSeeIn('@agent-setup-paste', 'Connect PostSensei for me')
        ->assertPresent('@agent-other-openclaw')
        ->assertNoJavaScriptErrors();
});
