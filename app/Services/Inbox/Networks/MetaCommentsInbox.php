<?php

declare(strict_types=1);

namespace App\Services\Inbox\Networks;

use App\Enums\SocialAccount\Platform;
use App\Exceptions\Inbox\InboxException;
use App\Models\InboxMessage;
use App\Models\SocialAccount;
use App\Services\Inbox\IncomingMessage;
use Carbon\CarbonImmutable;

/**
 * Instagram (either way of connecting) and Facebook Pages: comments on each recent post through
 * the Graph API, answered as a reply to the comment. Instagram needs its manage_comments scope;
 * a Facebook Page needs pages_read_user_content and pages_manage_engagement.
 */
class MetaCommentsInbox extends AbstractInboxNetwork
{
    public function fetch(SocialAccount $account, array $recentPostIds, CarbonImmutable $since): array
    {
        $api = $this->api($account);
        $isFacebook = $account->platform === Platform::Facebook;
        $messages = [];

        foreach ($recentPostIds as $postId) {
            $rows = (array) data_get($this->read($account, "{$api}/{$postId}/comments", [
                'fields' => $this->fields($isFacebook),
                'limit' => 50,
            ])->json(), 'data', []);

            foreach ($rows as $row) {
                $message = $this->message($account, $row, $postId, $isFacebook);

                if ($message === null || $message->receivedAt->lessThanOrEqualTo($since)) {
                    continue;
                }

                $messages[] = $message;
            }
        }

        return $messages;
    }

    public function reply(SocialAccount $account, InboxMessage $message, string $text): string
    {
        $api = $this->api($account);
        $edge = $this->replyEdge($account);

        $response = $this->ensureOk($this->http($account)->asForm()->post("{$api}/{$message->remote_id}/{$edge}", [
            'message' => $text,
        ]), 'reply');

        return (string) data_get($response->json(), 'id');
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function message(SocialAccount $account, array $row, string $postId, bool $isFacebook): ?IncomingMessage
    {
        if ($isFacebook) {
            $receivedAt = $this->time(data_get($row, 'created_time'));

            if ($receivedAt === null || data_get($row, 'from.id') === $account->platform_user_id) {
                return null;
            }

            return new IncomingMessage(
                remoteId: (string) data_get($row, 'id'),
                text: (string) data_get($row, 'message', ''),
                receivedAt: $receivedAt,
                remotePostId: $postId,
                authorName: data_get($row, 'from.name'),
                authorAvatarUrl: data_get($row, 'from.picture.data.url'),
                permalink: data_get($row, 'permalink_url'),
            );
        }

        $receivedAt = $this->time(data_get($row, 'timestamp'));

        if ($receivedAt === null || data_get($row, 'username') === $account->username) {
            return null;
        }

        return new IncomingMessage(
            remoteId: (string) data_get($row, 'id'),
            text: (string) data_get($row, 'text', ''),
            receivedAt: $receivedAt,
            remotePostId: $postId,
            authorName: data_get($row, 'username'),
            authorHandle: data_get($row, 'username'),
        );
    }

    private function fields(bool $isFacebook): string
    {
        if ($isFacebook) {
            return 'id,message,from{id,name,picture},created_time,permalink_url';
        }

        return 'id,text,username,timestamp';
    }

    /** A Facebook comment is answered with a comment on it; an Instagram one with a reply. */
    private function replyEdge(SocialAccount $account): string
    {
        if ($account->platform === Platform::Facebook) {
            return 'comments';
        }

        return 'replies';
    }

    private function api(SocialAccount $account): string
    {
        return match ($account->platform) {
            Platform::Instagram => (string) config('trypost.platforms.instagram.graph_api'),
            Platform::InstagramFacebook => (string) config('trypost.platforms.instagram-facebook.graph_api'),
            Platform::Facebook => (string) config('trypost.platforms.facebook.graph_api'),
            Platform::LinkedIn, Platform::LinkedInPage, Platform::X, Platform::TikTok, Platform::YouTube, Platform::Threads,
            Platform::Pinterest, Platform::Bluesky, Platform::Mastodon, Platform::Telegram, Platform::Discord,
            Platform::GoogleBusiness => throw InboxException::unsupported(),
        };
    }
}
