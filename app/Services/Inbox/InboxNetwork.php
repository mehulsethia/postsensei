<?php

declare(strict_types=1);

namespace App\Services\Inbox;

use App\Models\InboxMessage;
use App\Models\SocialAccount;
use Carbon\CarbonImmutable;

/**
 * How one network's comments and replies come into the Inbox, and how an answer goes back.
 */
interface InboxNetwork
{
    /**
     * Messages on the account's recent posts received after `$since`.
     *
     * @param  list<string>  $recentPostIds  the network ids of the account's recent posts
     * @return list<IncomingMessage>
     */
    public function fetch(SocialAccount $account, array $recentPostIds, CarbonImmutable $since): array;

    /**
     * Publishes the reply under the message and returns the network id of the reply.
     */
    public function reply(SocialAccount $account, InboxMessage $message, string $text): string;
}
