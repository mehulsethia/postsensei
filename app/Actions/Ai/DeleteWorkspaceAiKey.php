<?php

declare(strict_types=1);

namespace App\Actions\Ai;

use App\Enums\Ai\AiKeyStatus;
use App\Models\WorkspaceAiKey;
use Illuminate\Support\Facades\DB;

/**
 * Removes a workspace's key. When it was the active one, another working key of the workspace
 * takes over, so AI keeps running if the workspace has one.
 */
class DeleteWorkspaceAiKey
{
    public static function execute(WorkspaceAiKey $key): void
    {
        DB::transaction(function () use ($key): void {
            $wasActive = $key->is_active;
            $key->delete();

            if (! $wasActive) {
                return;
            }

            $next = WorkspaceAiKey::query()
                ->where('workspace_id', $key->workspace_id)
                ->where('status', AiKeyStatus::Working->value)
                ->oldest()
                ->first();

            $next?->forceFill(['is_active' => true])->save();
        });
    }
}
