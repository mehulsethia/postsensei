<?php

declare(strict_types=1);

use App\Http\Controllers\McpPageController;
use App\Http\Middleware\Mcp\AuthenticateMcp;
use App\Http\Middleware\Mcp\ChallengeChatGptToolCalls;
use App\Http\Middleware\Mcp\LoadMcpWorkspace;
use App\Mcp\Servers\TryPostServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

Route::middleware('throttle:mcp-oauth')->group(fn () => Mcp::oauthRoutes());

Mcp::web('/mcp', TryPostServer::class)
    ->middleware([ChallengeChatGptToolCalls::class, AuthenticateMcp::class.':api', LoadMcpWorkspace::class, 'throttle:mcp'])
    ->name('mcp.trypost');

/*
 * Registered after the MCP server so it takes over the transport's GET on the same URL: a
 * browser opening the MCP URL sees the MCP page, an MCP client still gets 405.
 */
Route::middleware('web')->get('/mcp', McpPageController::class)->name('mcp.page');
