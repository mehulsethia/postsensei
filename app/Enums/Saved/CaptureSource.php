<?php

declare(strict_types=1);

namespace App\Enums\Saved;

/** How a post reached Create > Saved: the Chrome extension, the link box on the page, or the API. */
enum CaptureSource: string
{
    case Extension = 'extension';
    case Link = 'link';
    case Api = 'api';
}
