<?php

declare(strict_types=1);

namespace App\Mail\Lifecycle;

use App\Enums\Lifecycle\CheckInStep;
use App\Models\User;

/** A few days after signup, the one step the owner is missing: a channel, or a first post. */
class CheckInMail extends FounderMail
{
    public function __construct(User $user, public CheckInStep $step)
    {
        parent::__construct($user);
    }

    protected function template(): string
    {
        return 'founder-check-in';
    }

    protected function subjectLine(): string
    {
        return match ($this->step) {
            CheckInStep::ConnectChannel => 'Your first channel takes a minute',
            CheckInStep::SchedulePost => 'Ready for your first post?',
        };
    }

    protected function preview(): string
    {
        return match ($this->step) {
            CheckInStep::ConnectChannel => 'One step unlocks everything else.',
            CheckInStep::SchedulePost => 'Your channel is connected. Here is the next step.',
        };
    }

    protected function data(): array
    {
        return [
            'step' => $this->step->value,
            'url' => match ($this->step) {
                CheckInStep::ConnectChannel => route('app.workspace.channels'),
                CheckInStep::SchedulePost => route('app.posts.index'),
            },
        ];
    }
}
