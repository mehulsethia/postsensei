<?php

declare(strict_types=1);

namespace App\Enums\Intelligence;

/**
 * Whether an entry may be sent to an AI provider.
 *
 * Mirrors the Intelligence service contract v1 (IntelligenceContractTest keeps them equal).
 * Labels are English only in Phase 2 (owner decision November 2026).
 */
enum Sensitivity: string
{
    case Normal = 'normal';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Private => 'Private',
        };
    }
}
