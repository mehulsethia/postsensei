<?php

declare(strict_types=1);

namespace App\Enums\Intelligence;

/**
 * How a draft uses a source post (Create > Remix). Mirrors the Intelligence service contract
 * (IntelligenceContractTest). English only (DECISIONS.md 017).
 */
enum RemixMode: string
{
    case Replicate = 'replicate';
    case OwnTake = 'own_take';
    case Angle = 'angle';

    public function label(): string
    {
        return match ($this) {
            self::Replicate => 'Same idea, my voice',
            self::OwnTake => 'Add my own take',
            self::Angle => 'Pick an angle',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Replicate => 'Rewrites the idea in your words and voice.',
            self::OwnTake => 'Leads with your insight, using the post as a starting point.',
            self::Angle => 'Writes from one angle you choose or AI suggests.',
        };
    }
}
