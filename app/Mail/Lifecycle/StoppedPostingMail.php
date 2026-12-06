<?php

declare(strict_types=1);

namespace App\Mail\Lifecycle;

/** An owner who posted before has scheduled nothing for two weeks. */
class StoppedPostingMail extends FounderMail
{
    protected function template(): string
    {
        return 'founder-stopped-posting';
    }

    protected function subjectLine(): string
    {
        return 'It has been a couple of weeks';
    }

    protected function preview(): string
    {
        return 'A few ways to make posting easier this week.';
    }

    protected function data(): array
    {
        return [
            'url' => route('app.posts.index'),
            'remixUrl' => route('app.create.remix.index'),
        ];
    }
}
