<?php

declare(strict_types=1);

namespace App\Actions\Ai;

use App\Models\WorkspaceAiKey;
use Illuminate\Support\Facades\DB;

/** Makes a key the one every in-app AI call of its workspace runs on. */
class ActivateWorkspaceAiKey
{
    public static function execute(WorkspaceAiKey $key): void
    {
        DB::transaction(function () use ($key): void {
            WorkspaceAiKey::query()
                ->where('workspace_id', $key->workspace_id)
                ->whereKeyNot($key->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $key->forceFill(['is_active' => true])->save();
        });
    }
}
