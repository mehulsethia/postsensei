<?php

declare(strict_types=1);

namespace App\Support\Billing;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Number;

/**
 * Dodo Payments sends amounts in the currency's smallest unit: cents for USD, but the yen
 * itself for JPY. Converted here once, so a ¥1,000 discount never reads ¥10.
 */
final class DodoAmount
{
    /** ISO 4217 currencies without a minor unit. */
    private const array ZERO_DECIMAL = ['BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];

    public static function value(int $amount, string $currency): float
    {
        if (in_array(strtoupper($currency), self::ZERO_DECIMAL, true)) {
            return (float) $amount;
        }

        return round($amount / 100, 2);
    }

    /** The amount as the viewer's language writes money. */
    public static function format(int $amount, string $currency): string
    {
        return (string) Number::currency(self::value($amount, $currency), strtoupper($currency), App::currentLocale());
    }
}
