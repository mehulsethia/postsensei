<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * `/pricing`: the plans of the hosted service, for anyone (English only, like the landing
 * page, DECISIONS.md 017 and 028). An install with the landing page off has no pricing page
 * either, and sends visitors to log in.
 */
class PricingController extends Controller
{
    public function __invoke(): Response|RedirectResponse
    {
        if (! config('trypost.landing.enabled')) {
            return redirect()->route('login');
        }

        return Inertia::render('Pricing', [
            'sourceCodeUrl' => config('trypost.source_code_url'),
            'docsUrl' => config('docs.url'),
            'privacyUrl' => config('trypost.legal.privacy_url'),
            'termsUrl' => config('trypost.legal.terms_url'),
        ]);
    }
}
