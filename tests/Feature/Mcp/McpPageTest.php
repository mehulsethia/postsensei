<?php

declare(strict_types=1);

test('a browser opening the MCP URL sees the MCP page with the URL to paste', function () {
    config(['trypost.landing.enabled' => true]);

    $this->get(route('mcp.page'), ['Accept' => 'text/html,application/xhtml+xml'])
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('McpServer')
            ->where('mcpUrl', route('mcp.trypost'))
            ->has('docsUrl'));
});

test('an MCP client opening an event stream still gets 405', function (string $accept) {
    config(['trypost.landing.enabled' => true]);

    $this->get(route('mcp.page'), ['Accept' => $accept])
        ->assertStatus(405)
        ->assertHeader('Allow', 'POST');
})->with([
    'event stream' => 'text/event-stream',
    'json and event stream' => 'application/json, text/event-stream',
    'no accept header' => '',
]);

test('an install without the landing page keeps the plain 405', function () {
    config(['trypost.landing.enabled' => false]);

    $this->get(route('mcp.page'), ['Accept' => 'text/html'])->assertStatus(405);
});

test('the MCP server still answers MCP requests on the same URL', function () {
    $this->postJson(route('mcp.trypost'), [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'initialize',
        'params' => ['protocolVersion' => '2025-06-18', 'capabilities' => [], 'clientInfo' => ['name' => 'test', 'version' => '1']],
    ], ['Accept' => 'application/json, text/event-stream'])
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate');
});
