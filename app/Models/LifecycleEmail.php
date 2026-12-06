<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Lifecycle\LifecycleEmailType;
use Database\Factories\LifecycleEmailFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A founder email sent to a user (`SendLifecycleEmails`); `created_at` is when it went
 * out. Most types go once per user; "stopped posting" goes again after the user posts.
 */
class LifecycleEmail extends Model
{
    /** @use HasFactory<LifecycleEmailFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'type',
    ];

    protected function casts(): array
    {
        return [
            'type' => LifecycleEmailType::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
