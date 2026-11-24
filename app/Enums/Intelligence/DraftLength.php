<?php

declare(strict_types=1);

namespace App\Enums\Intelligence;

/**
 * How long a draft should be.
 *
 * Mirrors the Intelligence service contract v1 (IntelligenceContractTest keeps them equal).
 * Labels are English only in Phase 2 (owner decision November 2026).
 */
enum DraftLength: string
{
    case Short = 'short';
    case Medium = 'medium';
    case Long = 'long';

    public function label(): string
    {
        return match ($this) {
            self::Short => 'Short',
            self::Medium => 'Medium',
            self::Long => 'Long',
        };
    }
}
