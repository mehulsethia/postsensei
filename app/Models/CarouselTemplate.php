<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Carousel\Layout;
use App\Enums\Carousel\Size;
use Database\Factories\CarouselTemplateFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A workspace's carousel design: a layout, a slide size and a theme (CarouselTheme).
 * Shared by every member of the workspace.
 */
class CarouselTemplate extends Model
{
    /** @use HasFactory<CarouselTemplateFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'name',
        'layout',
        'size',
        'theme',
    ];

    protected $attributes = [
        'layout' => Layout::DEFAULT->value,
        'size' => Size::DEFAULT->value,
    ];

    protected function casts(): array
    {
        return [
            'layout' => Layout::class,
            'size' => Size::class,
            'theme' => 'array',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
