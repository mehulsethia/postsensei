<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * A GET to the MCP URL. A browser (someone who opened the URL instead of pasting it into an
 * AI) gets the MCP page; anything else gets the 405 the MCP transport answers to a GET, since
 * the server opens no event stream. An install with the landing page off keeps the plain 405.
 */
class McpPageController extends Controller
{
    public function __invoke(Request $request): Response|HttpResponse
    {
        if (! $this->isBrowser($request) || ! config('trypost.landing.enabled')) {
            return response('', SymfonyResponse::HTTP_METHOD_NOT_ALLOWED)->header('Allow', 'POST');
        }

        return Inertia::render('McpServer', [
            'mcpUrl' => route('mcp.trypost'),
            'sourceCodeUrl' => config('trypost.source_code_url'),
            'docsUrl' => config('docs.url'),
            'privacyUrl' => config('trypost.legal.privacy_url'),
            'termsUrl' => config('trypost.legal.terms_url'),
        ]);
    }

    /** A page load or an Inertia visit, never an MCP client asking for an event stream. */
    private function isBrowser(Request $request): bool
    {
        if ($request->inertia()) {
            return true;
        }

        $accept = (string) $request->header('Accept');

        if (str_contains($accept, 'text/event-stream')) {
            return false;
        }

        return str_contains($accept, 'text/html');
    }
}
