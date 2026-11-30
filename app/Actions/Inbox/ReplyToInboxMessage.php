<?php

declare(strict_types=1);

namespace App\Actions\Inbox;

use App\Enums\Inbox\Status;
use App\Exceptions\Inbox\InboxException;
use App\Models\InboxMessage;
use App\Models\User;
use App\Services\Inbox\InboxNetworks;

/**
 * Publishes a reply under an Inbox message on its network and records who answered it. The
 * caller has checked the user may publish directly: a reply goes out in public at once.
 */
class ReplyToInboxMessage
{
    /**
     * @throws InboxException
     */
    public static function execute(InboxMessage $message, string $text, User $actor, bool $resolve): InboxMessage
    {
        $account = $message->socialAccount;
        $network = InboxNetworks::for($message->platform);

        if ($account === null || $network === null || ! InboxNetworks::reads($account)) {
            throw InboxException::unsupported();
        }

        $remoteId = $network->reply($account, $message, $text);

        $message->forceFill([
            'reply_text' => $text,
            'reply_remote_id' => $remoteId,
            'replied_at' => now(),
            'replied_by' => $actor->id,
            'read_at' => $message->read_at ?? now(),
            'status' => $resolve ? Status::Resolved : $message->status,
        ])->save();

        return $message;
    }
}
