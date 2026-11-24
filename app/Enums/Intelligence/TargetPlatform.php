<?php

declare(strict_types=1);

namespace App\Enums\Intelligence;

/**
 * The network a draft is written for.
 *
 * Mirrors the Intelligence service contract v1 (IntelligenceContractTest keeps them equal).
 * Labels are English only in Phase 2 (owner decision November 2026).
 */
enum TargetPlatform: string
{
    case Generic = 'generic';
    case LinkedIn = 'linkedin';
    case Threads = 'threads';

    public function label(): string
    {
        return match ($this) {
            self::Generic => 'Any network',
            self::LinkedIn => 'LinkedIn',
            self::Threads => 'Threads',
        };
    }
}
