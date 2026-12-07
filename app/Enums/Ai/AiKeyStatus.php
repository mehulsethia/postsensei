<?php

declare(strict_types=1);

namespace App\Enums\Ai;

/**
 * What the provider last said about a workspace's AI key. `Rejected` (invalid, revoked or
 * without access) stops every AI call until the key is replaced; `OutOfCredits` still lets
 * calls through, since topping up at the provider fixes it without touching PostSensei, and
 * the next call that works sets it back to `Working`.
 */
enum AiKeyStatus: string
{
    case Working = 'working';
    case Rejected = 'rejected';
    case OutOfCredits = 'out_of_credits';

    public function blocksCalls(): bool
    {
        return $this === self::Rejected;
    }

    /** A status the workspace admins are emailed about when the key moves into it. */
    public function notifiesAdmins(): bool
    {
        return match ($this) {
            self::Working => false,
            self::Rejected, self::OutOfCredits => true,
        };
    }
}
