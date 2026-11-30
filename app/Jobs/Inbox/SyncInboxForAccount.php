<?php

declare(strict_types=1);

namespace App\Jobs\Inbox;

use App\Actions\Inbox\SyncInbox;
use App\Exceptions\Analytics\AnalyticsCollectionException;
use App\Exceptions\Inbox\InboxException;
use App\Models\SocialAccount;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Reads one channel's new comments and replies. A network that refuses the read is logged and
 * tried again at the next sync; it never fails the queue.
 */
class SyncInboxForAccount implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public SocialAccount $account) {}

    public function uniqueId(): string
    {
        return $this->account->id;
    }

    public function handle(): void
    {
        try {
            SyncInbox::execute($this->account);
        } catch (InboxException|AnalyticsCollectionException $exception) {
            Log::warning('Inbox sync skipped', [
                'social_account_id' => $this->account->id,
                'platform' => $this->account->platform->value,
                'reason' => $exception->getMessage(),
            ]);
        }
    }
}
