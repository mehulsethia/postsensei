<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Carousel renderer (PostSensei)
    |--------------------------------------------------------------------------
    |
    | Carousels are HTML slides drawn by headless Chrome: a PDF for LinkedIn and
    | PNG images for the other networks (DECISIONS.md 016). Point the binary at
    | Google Chrome, Chromium or chrome-headless-shell. Nothing is downloaded.
    |
    */

    'chrome_binary' => env('CAROUSEL_CHROME_BINARY', '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'),

    'timeout' => (int) env('CAROUSEL_RENDER_TIMEOUT', 60),

    // Chrome will not start as root with its sandbox on, which is how the Docker image's queue
    // workers run. Turn it off only there; the container is the isolation.
    'no_sandbox' => (bool) env('CAROUSEL_CHROME_NO_SANDBOX', false),

    /*
    |--------------------------------------------------------------------------
    | Photos of imported threads
    |--------------------------------------------------------------------------
    |
    | A thread's photos are copied from the network's media hosts only (the host
    | itself or a subdomain of it), so a crafted response can never make the app
    | fetch anything else.
    |
    */

    'photo_hosts' => [
        'x' => ['pbs.twimg.com'],
        'threads' => ['cdninstagram.com', 'fbcdn.net'],
    ],

];
