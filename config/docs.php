<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Product documentation
    |--------------------------------------------------------------------------
    |
    | The user documentation is served by this app on its own host (Herd routes
    | every subdomain of the site here). Pages are Markdown in resources/docs;
    | the navigation below orders them. The frontend links here through
    | VITE_DOCS_URL, which must match.
    |
    */

    'url' => env('DOCS_URL', 'http://docs.postsensei.test'),

    'navigation' => [
        'Start here' => [
            '' => 'Introduction',
            'getting-started' => 'Getting started',
        ],
        'Your brand' => [
            'brand-brain' => 'Brand Brain',
            'ai/introduction' => 'Claude and MCP',
        ],
        'Create' => [
            'ideas-and-templates' => 'Ideas, templates and feeds',
            'saved' => 'Saved',
            'remix' => 'Remix',
            'carousels' => 'Carousels',
            'media-library' => 'Media library',
        ],
        'Publish' => [
            'publishing' => 'Posts, queue and calendar',
            'approvals' => 'Approvals and team',
            'knowledge-base/media' => 'Media rules per network',
        ],
        'Engage and learn' => [
            'home' => 'Home',
            'inbox' => 'Inbox',
            'insights' => 'Insights and what works',
            'repurpose' => 'Repurpose',
        ],
        'Networks' => [
            'platforms/linkedin' => 'LinkedIn',
            'platforms/threads' => 'Threads',
            'platforms/x-twitter' => 'X',
            'platforms/instagram' => 'Instagram',
            'platforms/facebook' => 'Facebook',
            'platforms/tiktok' => 'TikTok',
            'platforms/youtube' => 'YouTube',
            'platforms/pinterest' => 'Pinterest',
            'platforms/bluesky' => 'Bluesky',
            'platforms/mastodon' => 'Mastodon',
            'platforms/discord' => 'Discord',
            'platforms/telegram' => 'Telegram',
        ],
        'Legal' => [
            'legal/extension-privacy' => 'Extension privacy policy',
            'legal/extension-terms' => 'Extension terms of use',
        ],
    ],

];
