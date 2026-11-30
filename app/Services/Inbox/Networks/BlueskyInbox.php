<?php

declare(strict_types=1);

namespace App\Services\Inbox\Networks;

use App\Models\InboxMessage;
use App\Models\SocialAccount;
use App\Services\Inbox\IncomingMessage;
use App\Services\Social\BlueskyLexicon;
use Carbon\CarbonImmutable;

/**
 * Bluesky: replies, mentions and quotes from the account's notifications, answered as a reply
 * post whose root and parent come from the message's own reply refs.
 */
class BlueskyInbox extends AbstractInboxNetwork
{
    private const array REASONS = ['reply', 'mention', 'quote'];

    public function fetch(SocialAccount $account, array $recentPostIds, CarbonImmutable $since): array
    {
        $rows = (array) data_get($this->read($account, BlueskyLexicon::xrpc($account->bluesky_service, BlueskyLexicon::LIST_NOTIFICATIONS), [
            'limit' => 50,
        ])->json(), 'notifications', []);
        $messages = [];

        foreach ($rows as $row) {
            $receivedAt = $this->time(data_get($row, 'indexedAt'));

            if ($receivedAt === null || $receivedAt->lessThanOrEqualTo($since) || ! in_array(data_get($row, 'reason'), self::REASONS, true)) {
                continue;
            }

            $self = ['uri' => (string) data_get($row, 'uri'), 'cid' => (string) data_get($row, 'cid')];
            $handle = (string) data_get($row, 'author.handle');

            $messages[] = new IncomingMessage(
                remoteId: $self['uri'],
                text: (string) data_get($row, 'record.text', ''),
                receivedAt: $receivedAt,
                remotePostId: data_get($row, 'record.reply.parent.uri'),
                authorName: data_get($row, 'author.displayName') ?: $handle,
                authorHandle: $handle,
                authorAvatarUrl: data_get($row, 'author.avatar'),
                permalink: $this->permalink($handle, $self['uri']),
                replyContext: [
                    'parent' => $self,
                    'root' => (array) data_get($row, 'record.reply.root', $self),
                ],
            );
        }

        return $messages;
    }

    public function reply(SocialAccount $account, InboxMessage $message, string $text): string
    {
        $response = $this->ensureOk($this->http($account)->post(BlueskyLexicon::xrpc($account->bluesky_service, BlueskyLexicon::CREATE_RECORD), [
            'repo' => $account->platform_user_id,
            'collection' => BlueskyLexicon::FEED_POST,
            'record' => [
                '$type' => BlueskyLexicon::FEED_POST,
                'text' => $text,
                'createdAt' => now()->toIso8601ZuluString(),
                'reply' => [
                    'root' => data_get($message->reply_context, 'root'),
                    'parent' => data_get($message->reply_context, 'parent'),
                ],
            ],
        ]), 'reply');

        return (string) data_get($response->json(), 'uri');
    }

    private function permalink(string $handle, string $uri): string
    {
        $base = (string) config('trypost.platforms.bluesky.web_app');

        return "{$base}/profile/{$handle}/post/".basename($uri);
    }
}
