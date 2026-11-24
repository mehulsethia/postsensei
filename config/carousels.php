<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Carousel renderer (Personal Brand OS)
    |--------------------------------------------------------------------------
    |
    | Carousels are HTML slides drawn by headless Chrome: a PDF for LinkedIn and
    | PNG images for the other networks (DECISIONS.md 016). Point the binary at
    | Google Chrome, Chromium or chrome-headless-shell. Nothing is downloaded.
    |
    */

    'chrome_binary' => env('CAROUSEL_CHROME_BINARY', '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'),

    'timeout' => (int) env('CAROUSEL_RENDER_TIMEOUT', 60),

];
