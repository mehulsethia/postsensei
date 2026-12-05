<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Landing\NetworkPage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * `/channels` and `/channels/{network}`: the marketing pages of the social networks PostSensei
 * publishes to, for anyone (English only, like the landing page, DECISIONS.md 017 and 028). An
 * install with the landing page off has none of them, and sends visitors to log in.
 */
class NetworkPageController extends Controller
{
    public function index(): Response|RedirectResponse
    {
        if (! config('trypost.landing.enabled')) {
            return redirect()->route('login');
        }

        return Inertia::render('networks/Index', $this->footerProps());
    }

    public function show(NetworkPage $network): Response|RedirectResponse
    {
        if (! config('trypost.landing.enabled')) {
            return redirect()->route('login');
        }

        return Inertia::render('networks/Show', [
            ...$this->footerProps(),
            'network' => $network->value,
        ]);
    }

    /**
     * @return array{sourceCodeUrl: string|null, docsUrl: string|null, privacyUrl: string|null, termsUrl: string|null}
     */
    private function footerProps(): array
    {
        return [
            'sourceCodeUrl' => config('trypost.source_code_url'),
            'docsUrl' => config('docs.url'),
            'privacyUrl' => config('trypost.legal.privacy_url'),
            'termsUrl' => config('trypost.legal.terms_url'),
        ];
    }
}
