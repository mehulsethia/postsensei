<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Docs\MediaLimits;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * The product documentation: one Markdown file per page in resources/docs, rendered in the
 * docs layout. Pages are written by us, so their HTML is trusted; nothing comes from a user.
 */
class DocsController extends Controller
{
    private const string MEDIA_LIMITS = '[[media-limits]]';

    /** Stands for the app's own address in a page, so each environment's docs name its own host. */
    private const string APP_URL = '[[app-url]]';

    public function __invoke(?string $page = null): View
    {
        $slug = $page ?? 'index';
        $path = resource_path("docs/{$slug}.md");

        abort_unless(File::exists($path), 404);

        $markdown = str_replace(self::APP_URL, Str::rtrim((string) config('app.url'), '/'), File::get($path));
        $html = Str::markdown($markdown, ['html_input' => 'allow', 'allow_unsafe_links' => false]);

        if (str_contains($html, self::MEDIA_LIMITS)) {
            $table = view('docs.media-limits', ['sections' => MediaLimits::tables()])->render();
            $html = str_replace('<p>'.self::MEDIA_LIMITS.'</p>', $table, $html);
        }

        return view('docs.page', [
            'html' => $html,
            'title' => $this->title($html),
            'navigation' => $this->navigation((string) $page),
        ]);
    }

    /**
     * The navigation groups with each page's URL and whether it is the one shown.
     *
     * @return array<string, list<array{label: string, url: string, active: bool}>>
     */
    private function navigation(string $current): array
    {
        return collect((array) config('docs.navigation'))
            ->map(fn (array $pages): array => collect($pages)
                ->map(fn (string $label, string $slug): array => [
                    'label' => $label,
                    'url' => route('docs.show', array_filter(['page' => $slug])),
                    'active' => $slug === $current,
                ])
                ->values()
                ->all())
            ->all();
    }

    /** The page's first heading, for the browser tab. */
    private function title(string $html): string
    {
        if (preg_match('/<h1>(.*?)<\/h1>/s', $html, $match) !== 1) {
            return 'Documentation';
        }

        return strip_tags($match[1]);
    }
}
