<?php

declare(strict_types=1);

namespace App\Services\Inbox\Networks;

use App\Models\InboxMessage;
use App\Models\SocialAccount;
use App\Services\Inbox\IncomingMessage;
use Carbon\CarbonImmutable;

/**
 * Threads: replies to each recent post (`/{media}/replies`), answered as a reply post
 * (`reply_to_id`), created then published. Needs threads_read_replies and threads_manage_replies.
 */
class ThreadsInbox extends AbstractInboxNetwork
{
    public function fetch(SocialAccount $account, array $recentPostIds, CarbonImmutable $since): array
    {
        $api = (string) config('trypost.platforms.threads.graph_api');
        $messages = [];

        foreach ($recentPostIds as $postId) {
            $rows = (array) data_get($this->read($account, "{$api}/{$postId}/replies", [
                'fields' => 'id,text,username,timestamp,permalink',
            ])->json(), 'data', []);

            foreach ($rows as $row) {
                $receivedAt = $this->time(data_get($row, 'timestamp'));

                if ($receivedAt === null || $receivedAt->lessThanOrEqualTo($since) || data_get($row, 'username') === $account->username) {
                    continue;
                }

                $messages[] = new IncomingMessage(
                    remoteId: (string) data_get($row, 'id'),
                    text: (string) data_get($row, 'text', ''),
                    receivedAt: $receivedAt,
                    remotePostId: $postId,
                    authorName: data_get($row, 'username'),
                    authorHandle: data_get($row, 'username'),
                    permalink: data_get($row, 'permalink'),
                );
            }
        }

        return $messages;
    }

    public function reply(SocialAccount $account, InboxMessage $message, string $text): string
    {
        $api = (string) config('trypost.platforms.threads.graph_api');
        $container = $this->ensureOk($this->http($account)->asForm()->post("{$api}/me/threads", [
            'media_type' => 'TEXT',
            'text' => $text,
            'reply_to_id' => $message->remote_id,
        ]), 'reply');

        $published = $this->ensureOk($this->http($account)->asForm()->post("{$api}/me/threads_publish", [
            'creation_id' => data_get($container->json(), 'id'),
        ]), 'reply');

        return (string) data_get($published->json(), 'id');
    }
}
