<?php

declare(strict_types=1);

namespace App\Enums\Lifecycle;

/** The founder emails an account owner can get, each sent by `SendLifecycleEmails`. */
enum LifecycleEmailType: string
{
    case Welcome = 'welcome';
    case CheckIn = 'check_in';
    case TrialEnding = 'trial_ending';
    case StoppedPosting = 'stopped_posting';
}
