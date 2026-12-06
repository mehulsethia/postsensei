<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Lifecycle\SendLifecycleEmails;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lifecycle-emails:send')]
#[Description('Send the founder emails that are due (welcome, check-in, trial ending, stopped posting)')]
class SendLifecycleEmailsCommand extends Command
{
    public function handle(): int
    {
        $sent = SendLifecycleEmails::execute();

        $this->info("Sent {$sent} founder email(s).");

        return self::SUCCESS;
    }
}
