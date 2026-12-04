<?php

declare(strict_types=1);

namespace App\Enums\Billing;

use App\Models\Plan;

enum Interval: string
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    /**
     * Each interval of a plan is its own Dodo product, so the product says which one it is.
     */
    public static function forProduct(Plan $plan, ?string $productId): self
    {
        if (filled($plan->dodo_yearly_product_id) && $productId === $plan->dodo_yearly_product_id) {
            return self::Yearly;
        }

        return self::Monthly;
    }

    public function productIdFor(Plan $plan): ?string
    {
        return match ($this) {
            self::Monthly => $plan->dodo_monthly_product_id,
            self::Yearly => $plan->dodo_yearly_product_id,
        };
    }
}
