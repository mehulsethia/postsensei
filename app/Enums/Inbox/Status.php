<?php

declare(strict_types=1);

namespace App\Enums\Inbox;

enum Status: string
{
    case Open = 'open';
    case Resolved = 'resolved';

    public const DEFAULT = self::Open;
}
