<?php

declare(strict_types=1);

use App\Enums\Landing\AgentPage;
use App\Models\User;

test('the agents page is public, for guests and signed-in users', function () {
    config(['trypost.landing.enabled' => true]);

    $this->get(route('agents.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('agents/Index')->has('sourceCodeUrl')->has('docsUrl'));

    $this->actingAs(User::factory()->create())
        ->get(route('agents.index'))
        ->assertOk();
});

test('every agent has its page, with the MCP URL to connect it', function (AgentPage $agent) {
    config(['trypost.landing.enabled' => true]);

    $this->get(route('agents.show', $agent))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('agents/Show')
            ->where('agent', $agent->value)
            ->where('mcpUrl', route('mcp.trypost')));
})->with(AgentPage::cases());

test('an agent without a page is not found', function () {
    config(['trypost.landing.enabled' => true]);

    $this->get(route('agents.show', 'not-an-agent'))->assertNotFound();
});

test('an install without the landing page has no agent pages either', function () {
    config(['trypost.landing.enabled' => false]);

    $this->get(route('agents.index'))->assertRedirect(route('login'));
    $this->get(route('agents.show', AgentPage::OpenClaw))->assertRedirect(route('login'));
});

test('the agent pages copy covers exactly the agents with a page', function () {
    $copy = file_get_contents(resource_path('js/lib/agents.ts'));

    preg_match_all("/^\s+slug: '([a-z0-9-]+)',$/m", $copy, $matches);

    expect($matches[1])->toEqualCanonicalizing(array_column(AgentPage::cases(), 'value'));
});
