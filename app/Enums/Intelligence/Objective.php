<?php

declare(strict_types=1);

namespace App\Enums\Intelligence;

/**
 * What a draft sets out to do.
 *
 * Mirrors the Intelligence service contract v1 (IntelligenceContractTest keeps them equal).
 * Labels are English only in Phase 2 (owner decision November 2026).
 */
enum Objective: string
{
    case Educate = 'educate';
    case ShareStory = 'share_story';
    case Opinion = 'opinion';
    case Announce = 'announce';
    case Engage = 'engage';

    public function label(): string
    {
        return match ($this) {
            self::Educate => 'Teach something',
            self::ShareStory => 'Share a story',
            self::Opinion => 'Share an opinion',
            self::Announce => 'Announce news',
            self::Engage => 'Start a conversation',
        };
    }
}
