<?php

declare(strict_types=1);

namespace App\Services\Inbox\Networks;

use App\Models\InboxMessage;
use App\Models\SocialAccount;
use App\Services\Inbox\IncomingMessage;
use App\Services\Social\Mastodon\MastodonApi;
use Carbon\CarbonImmutable;

/**
 * Mastodon: mentions from the account's notifications (a reply to the user mentions them),
 * answered as a reply status that mentions the author back. Needs read:notifications.
 */
class MastodonInbox extends AbstractInboxNetwork
{
    public function fetch(SocialAccount $account, array $recentPostIds, CarbonImmutable $since): array
    {
        $rows = (array) $this->read($account, MastodonApi::url($account->mastodon_instance, 'notifications', [
            'types[]' => ['mention'],
            'limit' => 40,
        ]))->json();
        $messages = [];

        foreach ($rows as $row) {
            $receivedAt = $this->time(data_get($row, 'created_at'));

            if ($receivedAt === null || $receivedAt->lessThanOrEqualTo($since) || blank(data_get($row, 'status.id'))) {
                continue;
            }

            $messages[] = new IncomingMessage(
                remoteId: (string) data_get($row, 'status.id'),
                text: $this->plainText((string) data_get($row, 'status.content', '')),
                receivedAt: $receivedAt,
                remotePostId: data_get($row, 'status.in_reply_to_id'),
                authorName: data_get($row, 'account.display_name') ?: data_get($row, 'account.acct'),
                authorHandle: data_get($row, 'account.acct'),
                authorAvatarUrl: data_get($row, 'account.avatar'),
                permalink: data_get($row, 'status.url'),
                replyContext: ['acct' => data_get($row, 'account.acct'), 'visibility' => data_get($row, 'status.visibility')],
            );
        }

        return $messages;
    }

    public function reply(SocialAccount $account, InboxMessage $message, string $text): string
    {
        $mention = '@'.data_get($message->reply_context, 'acct', $message->author_handle);

        $response = $this->ensureOk($this->http($account)->post(MastodonApi::url($account->mastodon_instance, 'statuses'), [
            'status' => "{$mention} {$text}",
            'in_reply_to_id' => $message->remote_id,
            'visibility' => data_get($message->reply_context, 'visibility', 'public'),
        ]), 'reply');

        return (string) data_get($response->json(), 'id');
    }
}
