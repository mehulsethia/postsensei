<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Ai\AiKeyStatus;
use App\Enums\Ai\AiProvider;
use Database\Factories\WorkspaceAiKeyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A workspace's own API key for one AI provider (Settings > AI). At most one key of a
 * workspace is active, and every in-app AI call of that workspace runs on it; PostSensei's own
 * keys are never used for a workspace (founder decision December 6, 2026). The key is stored
 * encrypted and never leaves the server except in the call to its own provider.
 *
 * @property AiProvider $provider
 * @property AiKeyStatus $status
 */
class WorkspaceAiKey extends Model
{
    /** @use HasFactory<WorkspaceAiKeyFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'workspace_id',
        'created_by',
        'provider',
        'api_key',
        'key_hint',
        'model',
        'available_models',
        'is_active',
    ];

    protected $hidden = [
        'api_key',
    ];

    protected function casts(): array
    {
        return [
            'provider' => AiProvider::class,
            'status' => AiKeyStatus::class,
            'api_key' => 'encrypted',
            'available_models' => 'array',
            'is_active' => 'boolean',
            'status_changed_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** The last characters of a key, shown so admins can tell their keys apart. */
    public static function hintFor(string $apiKey): string
    {
        return mb_substr($apiKey, -4);
    }
}
