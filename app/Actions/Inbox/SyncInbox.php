<?php

declare(strict_types=1);

namespace App\Actions\Inbox;

use App\Enums\Post\PublishStatus;
use App\Models\AnalyticsPublication;
use App\Models\InboxMessage;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Services\Inbox\InboxNetworks;
use App\Services\Inbox\IncomingMessage;
use App\Support\Inbox\Triage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Brings a channel's new comments and replies into the Inbox. A message seen before keeps its
 * state (read, replied, resolved); only new ones are added. Returns how many were added.
 */
class SyncInbox
{
    public static function execute(SocialAccount $account): int
    {
        $network = InboxNetworks::for($account->platform);

        if ($network === null || ! InboxNetworks::reads($account)) {
            return 0;
        }

        $since = self::since($account);
        $added = 0;

        foreach ($network->fetch($account, self::recentPostIds($account), $since) as $incoming) {
            $added += self::store($account, $incoming) ? 1 : 0;
        }

        return $added;
    }

    /** The newest message already in, with a minute's overlap, else the start of the window. */
    private static function since(SocialAccount $account): CarbonImmutable
    {
        $latest = InboxMessage::query()->whereBelongsTo($account)->max('received_at');

        if ($latest === null) {
            return CarbonImmutable::now('UTC')->subDays((int) config('inbox.recent_days'));
        }

        return CarbonImmutable::parse($latest, 'UTC')->subMinute();
    }

    /**
     * The network ids of the channel's recent posts: published through the app or found by
     * analytics, newest first.
     *
     * @return list<string>
     */
    private static function recentPostIds(SocialAccount $account): array
    {
        $after = CarbonImmutable::now('UTC')->subDays((int) config('inbox.recent_days'));
        $limit = (int) config('inbox.posts_per_sync');

        $published = Post::query()->where('social_account_id', $account->id)
            ->where('publish_status', PublishStatus::Published)
            ->whereNotNull('platform_post_id')
            ->where('published_at', '>=', $after)
            ->latest('published_at')
            ->limit($limit)
            ->pluck('platform_post_id');

        $discovered = AnalyticsPublication::query()->where('social_account_id', $account->id)
            ->where('provider_published_at', '>=', $after)
            ->latest('provider_published_at')
            ->limit($limit)
            ->pluck('remote_id');

        return $published->merge($discovered)->filter()->unique()->take($limit)->map(fn (mixed $id): string => (string) $id)->values()->all();
    }

    private static function store(SocialAccount $account, IncomingMessage $incoming): bool
    {
        if (blank(trim($incoming->text))) {
            return false;
        }

        $message = InboxMessage::query()->firstOrNew([
            'social_account_id' => $account->id,
            'remote_id' => $incoming->remoteId,
        ]);

        if ($message->exists) {
            return false;
        }

        $post = self::post($account, $incoming->remotePostId);

        $message->fill([
            'workspace_id' => $account->workspace_id,
            'platform' => $account->platform,
            'post_id' => $post?->id,
            'remote_post_id' => $incoming->remotePostId,
            'permalink' => $incoming->permalink,
            'post_excerpt' => self::excerpt($post, $incoming),
            'author_name' => $incoming->authorName,
            'author_handle' => $incoming->authorHandle,
            'author_avatar_url' => $incoming->authorAvatarUrl,
            'text' => $incoming->text,
            'reply_context' => $incoming->replyContext,
            'intent' => Triage::intent($incoming->text),
            'sentiment' => Triage::sentiment($incoming->text),
            'received_at' => $incoming->receivedAt,
        ])->save();

        return true;
    }

    private static function post(SocialAccount $account, ?string $remotePostId): ?Post
    {
        if (blank($remotePostId)) {
            return null;
        }

        return Post::query()->where('social_account_id', $account->id)->where('platform_post_id', $remotePostId)->first();
    }

    private static function excerpt(?Post $post, IncomingMessage $incoming): ?string
    {
        if ($post === null) {
            return $incoming->postExcerpt;
        }

        return Str::limit(trim(strip_tags(str_replace(['</p>', '<br>'], ' ', (string) $post->content))), 140);
    }
}
