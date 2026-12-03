<?php

declare(strict_types=1);

namespace App\Enums\Intelligence;

/**
 * Where a source post for Create > Remix came from. `Manual` is text the user pasted or read
 * from a screenshot. Mirrors the Intelligence service contract (IntelligenceContractTest).
 */
enum SourceNetwork: string
{
    case X = 'x';
    case LinkedIn = 'linkedin';
    case Instagram = 'instagram';
    case Threads = 'threads';
    case Facebook = 'facebook';
    case TikTok = 'tiktok';
    case YouTube = 'youtube';
    case Bluesky = 'bluesky';
    case Mastodon = 'mastodon';
    case Pinterest = 'pinterest';
    case Web = 'web';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::X => 'X',
            self::LinkedIn => 'LinkedIn',
            self::Instagram => 'Instagram',
            self::Threads => 'Threads',
            self::Facebook => 'Facebook',
            self::TikTok => 'TikTok',
            self::YouTube => 'YouTube',
            self::Bluesky => 'Bluesky',
            self::Mastodon => 'Mastodon',
            self::Pinterest => 'Pinterest',
            self::Web => 'Web page',
            self::Manual => 'Pasted',
        };
    }
}
