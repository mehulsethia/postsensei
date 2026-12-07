<?php

declare(strict_types=1);

namespace App\Http\Resources\App;

use App\Models\WorkspaceAiKey;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A workspace AI key as Settings > AI shows it. The key itself is never sent, only its last
 * four characters.
 *
 * @mixin WorkspaceAiKey
 */
class WorkspaceAiKeyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'provider' => $this->provider->value,
            'provider_label' => $this->provider->label(),
            'key_hint' => $this->key_hint,
            'model' => $this->model,
            'available_models' => (array) $this->available_models,
            'is_active' => $this->is_active,
            'status' => $this->status->value,
            'status_changed_at' => $this->status_changed_at,
            'last_used_at' => $this->last_used_at,
            'created_at' => $this->created_at,
        ];
    }
}
