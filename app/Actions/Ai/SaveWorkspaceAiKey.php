<?php

declare(strict_types=1);

namespace App\Actions\Ai;

use App\Enums\Ai\AiKeyProblem;
use App\Enums\Ai\AiKeyStatus;
use App\Enums\Ai\AiProvider;
use App\Exceptions\Ai\AiKeyException;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceAiKey;
use App\Services\Ai\AiKeyVerifier;
use Illuminate\Support\Facades\DB;

/**
 * Adds a workspace's key for a provider, or replaces the one it had. The key is checked with
 * the provider first, so a wrong key is never saved; it starts on a preferred model it can use,
 * and becomes the active key when the workspace has no working one.
 */
class SaveWorkspaceAiKey
{
    /**
     * @throws AiKeyException when the provider refuses the key or lists no text model for it
     */
    public static function execute(User $user, Workspace $workspace, AiProvider $provider, string $apiKey): WorkspaceAiKey
    {
        $models = AiKeyVerifier::models($provider, $apiKey);
        $model = AiKeyVerifier::defaultModel($provider, $models);

        if ($model === null) {
            throw new AiKeyException(AiKeyProblem::ModelUnavailable, $provider);
        }

        return DB::transaction(function () use ($user, $workspace, $provider, $apiKey, $models, $model): WorkspaceAiKey {
            $active = $workspace->activeAiKey()->lockForUpdate()->first();
            $key = $workspace->aiKeys()->firstOrNew(['provider' => $provider]);
            $becomesActive = $active === null || $active->is($key) || $active->status !== AiKeyStatus::Working;

            if ($becomesActive && $active !== null && ! $active->is($key)) {
                $active->forceFill(['is_active' => false])->save();
            }

            $key->fill([
                'created_by' => $user->id,
                'api_key' => $apiKey,
                'key_hint' => WorkspaceAiKey::hintFor($apiKey),
                'model' => $model,
                'available_models' => $models,
                'is_active' => $becomesActive,
            ]);
            $key->forceFill(['status' => AiKeyStatus::Working, 'last_error' => null, 'status_changed_at' => now()]);
            $key->save();

            return $key;
        });
    }
}
