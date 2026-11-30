<?php

declare(strict_types=1);

namespace App\Exceptions\Inbox;

use RuntimeException;

/**
 * A network refused or failed an Inbox read or reply. The message is written for the user.
 */
class InboxException extends RuntimeException
{
    public static function network(string $action, int $status): self
    {
        if ($action === 'reply') {
            return new self("The network refused the reply (HTTP {$status}). Try again, or answer in the network's own app.");
        }

        return new self("Couldn't read new messages from the network (HTTP {$status}).");
    }

    public static function unsupported(): self
    {
        return new self("This network doesn't let apps read or answer comments, so answer it in the network's own app.");
    }
}
