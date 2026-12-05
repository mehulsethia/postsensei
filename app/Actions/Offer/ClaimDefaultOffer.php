<?php

declare(strict_types=1);

namespace App\Actions\Offer;

use App\Models\Account;

/**
 * Claims the default offer (`trypost.default_offer`, `DEFAULT_OFFER`) for an owner who reaches
 * the plan step without one of their own, so every new signup gets the 7-day trial the
 * marketing pages promise (founder decision December 5, 2026). A claimed offer always wins,
 * and `ClaimOffer` keeps the offer's own rules: a former customer never gets a
 * first-subscription trial again.
 */
class ClaimDefaultOffer
{
    public static function execute(Account $account): void
    {
        $slug = config('trypost.default_offer');

        if (blank($slug) || filled($account->currentOffer())) {
            return;
        }

        ClaimOffer::execute($account, (string) $slug);
    }
}
