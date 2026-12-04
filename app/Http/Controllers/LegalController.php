<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * `/legal/<page>`: PostSensei Cloud's legal documents, one Markdown file per page in
 * resources/legal, rendered in the docs style on the app's own host. Only pages listed in
 * config('legal.pages') are served. The pages are written by us, so their HTML is trusted.
 */
class LegalController extends Controller
{
    public function __invoke(?string $page = null): View
    {
        abort_unless(config('legal.enabled'), 404);

        if ($page === null) {
            return view('legal.page', [
                'html' => null,
                'title' => 'Legal',
                'navigation' => $this->navigation(null),
            ]);
        }

        abort_unless(array_key_exists($page, (array) config('legal.pages')), 404);

        $path = resource_path("legal/{$page}.md");

        abort_unless(File::exists($path), 404);

        $html = Str::markdown(File::get($path), ['html_input' => 'allow', 'allow_unsafe_links' => false]);

        return view('legal.page', [
            'html' => $html,
            'title' => (string) data_get(config('legal.pages'), $page),
            'navigation' => $this->navigation($page),
        ]);
    }

    /**
     * Every legal page with its URL and whether it is the one shown.
     *
     * @return list<array{label: string, url: string, active: bool}>
     */
    private function navigation(?string $current): array
    {
        return collect((array) config('legal.pages'))
            ->map(fn (string $label, string $slug): array => [
                'label' => $label,
                'url' => route('legal.show', ['page' => $slug]),
                'active' => $slug === $current,
            ])
            ->values()
            ->all();
    }
}
