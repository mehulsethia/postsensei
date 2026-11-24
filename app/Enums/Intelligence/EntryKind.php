<?php

declare(strict_types=1);

namespace App\Enums\Intelligence;

/**
 * The kinds of Brand Brain entry. Mirrors `ENTRY_KINDS` in the service contract.
 * Labels are English only in Phase 2 (owner decision November 2026).
 */
enum EntryKind: string
{
    case Identity = 'identity';
    case Positioning = 'positioning';
    case Biography = 'biography';
    case Expertise = 'expertise';
    case Audience = 'audience';
    case Pillar = 'pillar';
    case Voice = 'voice';
    case Sample = 'sample';
    case Story = 'story';
    case Fact = 'fact';
    case Opinion = 'opinion';
    case Achievement = 'achievement';
    case LexiconUse = 'lexicon_use';
    case LexiconAvoid = 'lexicon_avoid';
    case Exclusion = 'exclusion';
    case Correction = 'correction';

    public function label(): string
    {
        return match ($this) {
            self::Identity => 'Identity',
            self::Positioning => 'Positioning',
            self::Biography => 'Biography',
            self::Expertise => 'Expertise',
            self::Audience => 'Audience',
            self::Pillar => 'Content pillar',
            self::Voice => 'Voice and tone',
            self::Sample => 'Writing sample',
            self::Story => 'Story',
            self::Fact => 'Fact or claim',
            self::Opinion => 'Opinion',
            self::Achievement => 'Achievement',
            self::LexiconUse => 'Words to use',
            self::LexiconAvoid => 'Words to avoid',
            self::Exclusion => 'Exclusion',
            self::Correction => 'Correction',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Identity => 'Who you are, in a sentence or two.',
            self::Positioning => 'What you stand for and how you differ.',
            self::Biography => 'Your background and professional path.',
            self::Expertise => 'Topics you can speak on with authority.',
            self::Audience => 'A group of people you write for.',
            self::Pillar => 'A recurring theme your content returns to.',
            self::Voice => 'How you sound: tone, rhythm, formatting.',
            self::Sample => 'A post that sounds like you.',
            self::Story => 'A personal experience you are happy to share.',
            self::Fact => 'A fact, number or claim you have confirmed.',
            self::Opinion => 'A point of view you hold.',
            self::Achievement => 'A result or milestone you can cite.',
            self::LexiconUse => 'Words and phrases you like to use.',
            self::LexiconAvoid => 'Words and phrases a draft must never use.',
            self::Exclusion => 'A topic drafts must never mention.',
            self::Correction => 'Something outdated or wrong that drafts must not repeat.',
        };
    }

    /**
     * Kinds that state facts about the person. An unverified one never reaches a draft as fact
     * (FACTUAL_KINDS in services/intelligence/src/context/assemble.ts).
     */
    public function isFactual(): bool
    {
        return in_array($this, [self::Biography, self::Story, self::Fact, self::Achievement], true);
    }

    /** Kinds whose meaning is a list of words (attributes.terms), required for the lexicon kinds. */
    public function takesTerms(): bool
    {
        return in_array($this, [self::LexiconUse, self::LexiconAvoid, self::Exclusion], true);
    }

    public function requiresTerms(): bool
    {
        return in_array($this, [self::LexiconUse, self::LexiconAvoid], true);
    }
}
