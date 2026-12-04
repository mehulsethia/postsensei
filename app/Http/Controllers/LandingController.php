<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * `/`: the public landing page for guests (English only, like the PostSensei features,
 * DECISIONS.md 017). A signed-in user goes to Home; an install with the landing page off
 * sends guests to log in.
 */
class LandingController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->route('app.dashboard');
        }

        if (! config('trypost.landing.enabled')) {
            return redirect()->route('login');
        }

        return Inertia::render('Landing', [
            'sourceCodeUrl' => config('trypost.source_code_url'),
            'docsUrl' => config('docs.url'),
            'privacyUrl' => config('trypost.legal.privacy_url'),
            'termsUrl' => config('trypost.legal.terms_url'),
        ]);
    }
}
