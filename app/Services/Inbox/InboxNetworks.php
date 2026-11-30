<?php

declare(strict_types=1);

namespace App\Services\Inbox;

use App\Enums\SocialAccount\GatedFeature;
use App\Enums\SocialAccount\Platform;
use App\Models\SocialAccount;
use App\Services\Inbox\Networks\BlueskyInbox;
use App\Services\Inbox\Networks\MastodonInbox;
use App\Services\Inbox\Networks\MetaCommentsInbox;
use App\Services\Inbox\Networks\ThreadsInbox;
use App\Services\Inbox\Networks\XInbox;
use App\Support\ChannelPermissions;

/**
 * Which networks the Inbox reads, and whether one channel can be read: its network is
 * supported, X is turned on (it bills every read), and the channel granted the Inbox scopes.
 * LinkedIn, TikTok, YouTube, Pinterest and the rest offer apps no comment access we can use.
 */
final class InboxNetworks
{
    /** @return list<Platform> */
    public static function platforms(): array
    {
        return [
            Platform::Threads,
            Platform::Instagram,
            Platform::InstagramFacebook,
            Platform::Facebook,
            Platform::Mastodon,
            Platform::Bluesky,
            Platform::X,
        ];
    }

    public static function for(Platform $platform): ?InboxNetwork
    {
        return match ($platform) {
            Platform::Threads => app(ThreadsInbox::class),
            Platform::Instagram, Platform::InstagramFacebook, Platform::Facebook => app(MetaCommentsInbox::class),
            Platform::Mastodon => app(MastodonInbox::class),
            Platform::Bluesky => app(BlueskyInbox::class),
            Platform::X => app(XInbox::class),
            Platform::LinkedIn, Platform::LinkedInPage, Platform::TikTok, Platform::YouTube, Platform::Pinterest,
            Platform::Telegram, Platform::Discord, Platform::GoogleBusiness => null,
        };
    }

    /** Why a channel is not read, or null when it is. */
    public static function unavailableReason(SocialAccount $account): ?string
    {
        if (! in_array($account->platform, self::platforms(), true)) {
            return "{$account->platform->label()} doesn't let apps read comments.";
        }

        if ($account->platform === Platform::X && ! config('inbox.x_enabled')) {
            return 'X charges for every read, so the Inbox reads X only when INBOX_X_ENABLED is on.';
        }

        if (! ChannelPermissions::permits($account, GatedFeature::Inbox)) {
            return 'Reconnect this channel and allow access to comments.';
        }

        return null;
    }

    public static function reads(SocialAccount $account): bool
    {
        return self::unavailableReason($account) === null;
    }
}
