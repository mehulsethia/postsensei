<?php

declare(strict_types=1);

namespace App\Services\Inbox\Networks;

use App\Models\InboxMessage;
use App\Models\SocialAccount;
use App\Services\Inbox\IncomingMessage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * X: replies in each recent post's conversation (recent search), answered with a reply post.
 * X bills every read, so the Inbox only reads X when INBOX_X_ENABLED is on.
 */
class XInbox extends AbstractInboxNetwork
{
    public function fetch(SocialAccount $account, array $recentPostIds, CarbonImmutable $since): array
    {
        $api = (string) config('trypost.platforms.x.api');
        $messages = [];

        foreach ($recentPostIds as $postId) {
            $body = $this->read($account, "{$api}/tweets/search/recent", [
                'query' => "conversation_id:{$postId} -is:retweet",
                'start_time' => $since->toIso8601ZuluString(),
                'tweet.fields' => 'author_id,created_at',
                'expansions' => 'author_id',
                'user.fields' => 'name,username,profile_image_url',
                'max_results' => 50,
            ])->json();

            /** @var Collection<string, array<string, mixed>> $users */
            $users = collect((array) data_get($body, 'includes.users', []))->keyBy('id');

            foreach ((array) data_get($body, 'data', []) as $row) {
                $receivedAt = $this->time(data_get($row, 'created_at'));

                if ($receivedAt === null || data_get($row, 'author_id') === $account->platform_user_id) {
                    continue;
                }

                $user = $users->get((string) data_get($row, 'author_id'), []);

                $messages[] = new IncomingMessage(
                    remoteId: (string) data_get($row, 'id'),
                    text: (string) data_get($row, 'text', ''),
                    receivedAt: $receivedAt,
                    remotePostId: $postId,
                    authorName: data_get($user, 'name'),
                    authorHandle: data_get($user, 'username'),
                    authorAvatarUrl: data_get($user, 'profile_image_url'),
                    permalink: config('trypost.platforms.x.web_app').'/i/web/status/'.data_get($row, 'id'),
                );
            }
        }

        return $messages;
    }

    public function reply(SocialAccount $account, InboxMessage $message, string $text): string
    {
        $api = (string) config('trypost.platforms.x.api');

        $response = $this->ensureOk($this->http($account)->post("{$api}/tweets", [
            'text' => $text,
            'reply' => ['in_reply_to_tweet_id' => $message->remote_id],
        ]), 'reply');

        return (string) data_get($response->json(), 'data.id');
    }
}
