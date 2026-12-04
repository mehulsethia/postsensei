<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Plan\Slug;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'slug',
        'name',
        'dodo_monthly_product_id',
        'dodo_yearly_product_id',
        'workspace_limit',
        'sort',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'slug' => Slug::class,
            'is_archived' => 'boolean',
            'workspace_limit' => 'integer',
            'sort' => 'integer',
        ];
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_archived', false);
    }

    /**
     * The plan a Dodo product belongs to (each interval is its own product).
     *
     * @param  array<int, string>  $productIds
     */
    public function scopeForDodoProducts(Builder $query, array $productIds): Builder
    {
        return $query->where(function (Builder $query) use ($productIds): void {
            $query->whereIn('dodo_monthly_product_id', $productIds)
                ->orWhereIn('dodo_yearly_product_id', $productIds);
        });
    }
}
