<?php

declare(strict_types=1);

namespace App\Enums\Lifecycle;

/** The step a check-in email asks for: whichever the owner has not done yet. */
enum CheckInStep: string
{
    case ConnectChannel = 'connect_channel';
    case SchedulePost = 'schedule_post';
}
