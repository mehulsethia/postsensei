<?php

declare(strict_types=1);

namespace App\Console\Commands\Inbox;

use App\Enums\SocialAccount\Status;
use App\Jobs\Inbox\SyncInboxForAccount;
use App\Models\SocialAccount;
use App\Services\Inbox\InboxNetworks;
use Illuminate\Console\Command;

class SyncInboxCommand extends Command
{
    protected $signature = 'inbox:sync';

    protected $description = 'Queue a read of new comments and replies for every connected channel the Inbox supports';

    public function handle(): int
    {
        $queued = 0;

        SocialAccount::query()
            ->where('status', Status::Connected)
            ->whereIn('platform', InboxNetworks::platforms())
            ->each(function (SocialAccount $account) use (&$queued): void {
                if (! InboxNetworks::reads($account)) {
                    return;
                }

                SyncInboxForAccount::dispatch($account);
                $queued++;
            });

        $this->info("Queued {$queued} channels.");

        return self::SUCCESS;
    }
}
