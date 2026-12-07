<?php

declare(strict_types=1);

namespace App\Jobs\Intelligence;

use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Deletes a deleted workspace's Brand Brain, drafts and usage from the Intelligence service, so
 * the privacy policy's promise (account data deleted within 30 days) holds there too. Queued
 * after the workspace is gone, and retried for about a day if the service is down; a purge of a
 * workspace with nothing left succeeds, so a retry is harmless.
 */
class PurgeIntelligenceWorkspace implements ShouldQueue
{
    use Queueable;

    /** The assertion's subject when the workspace has no owner left to name. */
    public const string SYSTEM_USER = '00000000-0000-0000-0000-000000000000';

    public int $tries = 12;

    public function __construct(
        public string $userId,
        public string $workspaceId,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900, 3600, 7200];
    }

    public function handle(IntelligenceClient $client): void
    {
        $client->purgeWorkspace($this->userId, $this->workspaceId);
    }
}
