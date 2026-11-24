<?php

declare(strict_types=1);

namespace App\Enums\SocialAccount;

enum LocalPublishOutcome: string
{
    case Success = 'success';
    case Retry = 'retry';
    case Unknown = 'unknown';
}
