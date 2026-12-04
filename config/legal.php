<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Legal pages
    |--------------------------------------------------------------------------
    |
    | PostSensei Cloud's terms, privacy policy and the rest, served on the app's
    | own host at /legal/<page>. Each page is Markdown in resources/legal. They
    | name PostSensei's operator, so another install turns them off and links its
    | own documents through LEGAL_TERMS_URL and LEGAL_PRIVACY_URL.
    |
    */

    'enabled' => (bool) env('LEGAL_PAGES_ENABLED', true),

    'pages' => [
        'terms' => 'Terms of service',
        'privacy' => 'Privacy policy',
        'cookies' => 'Cookie policy',
        'dpa' => 'Data processing agreement',
        'subprocessors' => 'Subprocessors',
        'extension-privacy' => 'Chrome extension privacy policy',
        'extension-terms' => 'Chrome extension terms of use',
    ],

];
