<?php

declare(strict_types=1);

namespace App\Enums\Intelligence;

/**
 * Whether an entry is confirmed or still a claim to check.
 *
 * Mirrors the Intelligence service contract v1 (IntelligenceContractTest keeps them equal).
 * Labels are English only in Phase 2 (owner decision November 2026).
 */
enum Verification: string
{
    case Confirmed = 'confirmed';
    case Unverified = 'unverified';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Confirmed',
            self::Unverified => 'Unverified',
        };
    }
}
