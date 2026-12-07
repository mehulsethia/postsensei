<?php

declare(strict_types=1);

namespace App\Actions\Ai;

use App\Enums\Ai\AiKeyStatus;
use App\Mail\AiKeyProblemMail;
use App\Models\User;
use App\Models\WorkspaceAiKey;
use Illuminate\Support\Facades\Mail;

/**
 * Writes what the provider last said about a workspace's AI key. Only a change of status is
 * written (a conditional update, so two requests failing together record it once), and moving
 * into a status admins must act on emails every admin of the workspace once.
 */
class RecordAiKeyStatus
{
    public static function execute(WorkspaceAiKey $key, AiKeyStatus $status, ?string $error = null): void
    {
        $changed = WorkspaceAiKey::query()
            ->whereKey($key->id)
            ->where('status', '!=', $status->value)
            ->update([
                'status' => $status->value,
                'last_error' => $error === null ? null : mb_substr($error, 0, 250),
                'status_changed_at' => now(),
            ]);

        $key->refresh();

        if ($changed === 0 || ! $status->notifiesAdmins()) {
            return;
        }

        $key->workspace->admins()->each(function (User $admin) use ($key): void {
            Mail::to($admin)->send(new AiKeyProblemMail($key));
        });
    }

    /** A call on the key worked: it is working again, and its last use is noted. */
    public static function worked(WorkspaceAiKey $key): void
    {
        if ($key->status !== AiKeyStatus::Working) {
            self::execute($key, AiKeyStatus::Working);
        }

        if ($key->last_used_at === null || $key->last_used_at->lt(now()->subMinute())) {
            $key->forceFill(['last_used_at' => now()])->saveQuietly();
        }
    }
}
