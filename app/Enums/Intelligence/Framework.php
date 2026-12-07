<?php

declare(strict_types=1);

namespace App\Enums\Intelligence;

/**
 * A content framework a draft can follow, step by step.
 *
 * Mirrors the Intelligence service contract (FRAMEWORK_DEFINITIONS; IntelligenceContractTest
 * keeps the keys, names, steps and descriptions equal). English only, like every PostSensei
 * feature (DECISIONS.md 017). Used by Brand Brain Generate, Create > Remix and Claude (MCP).
 */
enum Framework: string
{
    case Aida = 'aida';
    case Pas = 'pas';
    case Bab = 'bab';
    case Star = 'star';
    case Fab = 'fab';
    case Hero = 'hero';
    case Scqa = 'scqa';
    case Hear = 'hear';
    case Prep = 'prep';
    case Cars = 'cars';
    case Quest = 'quest';
    case Sds = 'sds';

    public function label(): string
    {
        return match ($this) {
            self::Aida => 'AIDA',
            self::Pas => 'PAS',
            self::Bab => 'Before-After-Bridge',
            self::Star => 'STAR',
            self::Fab => 'FAB',
            self::Hero => 'HERO',
            self::Scqa => 'SCQA',
            self::Hear => 'HEAR',
            self::Prep => 'PREP',
            self::Cars => 'CARS',
            self::Quest => 'QUEST',
            self::Sds => 'SDS',
        };
    }

    /**
     * @return list<string>
     */
    public function steps(): array
    {
        return match ($this) {
            self::Aida => ['Attention', 'Interest', 'Desire', 'Action'],
            self::Pas => ['Problem', 'Agitate', 'Solution'],
            self::Bab => ['Before', 'After', 'Bridge'],
            self::Star => ['Situation', 'Task', 'Action', 'Result'],
            self::Fab => ['Features', 'Advantages', 'Benefits'],
            self::Hero => ['Hook', 'Explanation', 'Result', 'Offer'],
            self::Scqa => ['Situation', 'Complication', 'Question', 'Answer'],
            self::Hear => ['Hook', 'Example', 'Analysis', 'Recommendation'],
            self::Prep => ['Point', 'Reason', 'Example', 'Point'],
            self::Cars => ['Context', 'Action', 'Result', 'Significance'],
            self::Quest => ['Qualify', 'Understand', 'Educate', 'Stimulate', 'Transition'],
            self::Sds => ['Situation', 'Diagnosis', 'Solution'],
        };
    }

    public function bestFor(): string
    {
        return match ($this) {
            self::Aida => 'Moving the reader to act on something.',
            self::Pas => 'A pain your audience feels, and the way out.',
            self::Bab => 'Showing a transformation and how to get there.',
            self::Star => 'A story of something you did and how it turned out.',
            self::Fab => 'Explaining a product, tool or offer.',
            self::Hero => 'Teaching something and ending with an offer.',
            self::Scqa => 'Explaining a problem and its answer clearly.',
            self::Hear => 'Breaking down an example and what to learn from it.',
            self::Prep => 'Making one argument stick.',
            self::Cars => 'Sharing a result and why it matters.',
            self::Quest => 'Speaking to one audience and moving them to a next step.',
            self::Sds => 'Diagnosing a common mistake and fixing it.',
        };
    }

    /**
     * @return array{value: string, label: string, steps: list<string>, best_for: string}
     */
    /**
     * The framework as the app's pages show it, in the viewer's language
     * (`brand_brain.frameworks.*`); `toOption()` stays English for MCP and the contract.
     *
     * @return array{value: string, label: string, steps: list<string>, best_for: string}
     */
    public function toTranslatedOption(): array
    {
        return [
            'value' => $this->value,
            'label' => __("brand_brain.frameworks.{$this->value}.label"),
            'steps' => array_values((array) __("brand_brain.frameworks.{$this->value}.steps")),
            'best_for' => __("brand_brain.frameworks.{$this->value}.best_for"),
        ];
    }

    public function toOption(): array
    {
        return ['value' => $this->value, 'label' => $this->label(), 'steps' => $this->steps(), 'best_for' => $this->bestFor()];
    }
}
