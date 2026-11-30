<?php

declare(strict_types=1);

namespace App\Enums\Inbox;

/**
 * What a message asks of the user, guessed from its words so the Inbox can sort what needs an
 * answer first. A guess on purpose: the user can always read the message itself.
 * English only (DECISIONS.md 017).
 */
enum Intent: string
{
    case Question = 'question';
    case Complaint = 'complaint';
    case Praise = 'praise';
    case Comment = 'comment';

    public function label(): string
    {
        return match ($this) {
            self::Question => 'Question',
            self::Complaint => 'Complaint',
            self::Praise => 'Praise',
            self::Comment => 'Comment',
        };
    }
}
