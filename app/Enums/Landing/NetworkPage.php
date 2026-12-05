<?php

declare(strict_types=1);

namespace App\Enums\Landing;

/**
 * The social networks with a marketing page at `/channels/{network}` (English only, like the
 * landing page, DECISIONS.md 017 and 028). The copy of each page lives in
 * `resources/js/lib/networks.ts`, keyed by these values; `NetworkPagesTest` keeps the two
 * lists equal.
 */
enum NetworkPage: string
{
    case Instagram = 'instagram';
    case Facebook = 'facebook';
    case LinkedIn = 'linkedin';
    case X = 'x';
    case YouTube = 'youtube';
    case TikTok = 'tiktok';
    case Threads = 'threads';
    case Bluesky = 'bluesky';
    case Mastodon = 'mastodon';
    case Pinterest = 'pinterest';
    case Discord = 'discord';
    case Telegram = 'telegram';
    case GoogleBusinessProfile = 'google-business-profile';
}
