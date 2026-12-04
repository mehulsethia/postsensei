<?php

declare(strict_types=1);

namespace App\Models\Traits;

use App\Support\AttributionKeys;
use BackedEnum;
use Illuminate\Support\Str;

/**
 * The owner's attribution and Welcome answers, sent as metadata when their account's Dodo
 * customer is created (`EnsureDodoCustomer`), so they survive an abandoned checkout.
 */
trait DescribesBillingCustomer
{
    private const array BILLING_METADATA_ATTRIBUTES = [
        ...AttributionKeys::UTM,
        ...AttributionKeys::CLICK_ID,
        'persona',
        'goals',
        'previous_software',
        'referral_source',
    ];

    /**
     * Filled answers only, each cut to 500 characters.
     *
     * @return array<string, string>
     */
    public function billingMetadata(): array
    {
        return collect($this->only(self::BILLING_METADATA_ATTRIBUTES))
            ->map(fn (mixed $value): string => self::metadataValue($value))
            ->filter(filled(...))
            ->map(fn (string $value): string => Str::limit($value, 500, ''))
            ->all();
    }

    private static function metadataValue(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if (is_array($value)) {
            return implode(',', $value);
        }

        return (string) $value;
    }
}
