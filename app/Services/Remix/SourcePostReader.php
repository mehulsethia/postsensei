<?php

declare(strict_types=1);

namespace App\Services\Remix;

use App\Exceptions\Remix\SourcePostException;
use App\Models\Workspace;
use App\Support\Remix\SourcePost;
use Illuminate\Support\Uri;

/**
 * Reads one network's posts for Create > Remix, from public sources only: open APIs, oEmbed or
 * the page's own tags, never a login.
 */
interface SourcePostReader
{
    public function handles(Uri $uri): bool;

    /**
     * @throws SourcePostException
     */
    public function read(Uri $uri, Workspace $workspace): SourcePost;
}
