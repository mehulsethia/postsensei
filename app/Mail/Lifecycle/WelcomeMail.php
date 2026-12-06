<?php

declare(strict_types=1);

namespace App\Mail\Lifecycle;

/** Sent shortly after an owner signs up: who the founder is and the three first steps. */
class WelcomeMail extends FounderMail
{
    protected function template(): string
    {
        return 'founder-welcome';
    }

    protected function subjectLine(): string
    {
        return 'Welcome to PostSensei';
    }

    protected function preview(): string
    {
        return 'Three things to do first, and how to reach me.';
    }

    protected function data(): array
    {
        return ['url' => route('app.dashboard')];
    }
}
