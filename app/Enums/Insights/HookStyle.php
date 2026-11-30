<?php

declare(strict_types=1);

namespace App\Enums\Insights;

use App\Support\Hashtags;
use Illuminate\Support\Str;

/**
 * How a post opens, read from its first line. A rough classification on purpose: it groups
 * posts so "What works" can compare openings, and Claude can lean on the ones that win.
 * English only (DECISIONS.md 017).
 */
enum HookStyle: string
{
    case Question = 'question';
    case HowTo = 'how_to';
    case Number = 'number';
    case Contrarian = 'contrarian';
    case Story = 'story';
    case Statement = 'statement';

    private const string CONTRARIAN = '/\b(unpopular opinion|stop |don\'t|do not|never|myth|wrong|overrated|nobody tells you)\b/i';

    private const string STORY = '/^(i |i\'m |i\'ve |my |when i |last (week|year|month)|yesterday|today i|\d{4}[,:]? )/i';

    public static function of(string $firstLine): self
    {
        $line = trim((string) preg_replace(Hashtags::PATTERN, '', $firstLine));

        if (Str::endsWith($line, '?')) {
            return self::Question;
        }

        if (preg_match('/^(how |why |what )/i', $line) === 1) {
            return self::HowTo;
        }

        if (preg_match('/^\d+\s|\b\d+ (ways|things|lessons|steps|mistakes|tips|rules)\b/i', $line) === 1) {
            return self::Number;
        }

        if (preg_match(self::CONTRARIAN, $line) === 1) {
            return self::Contrarian;
        }

        if (preg_match(self::STORY, $line) === 1) {
            return self::Story;
        }

        return self::Statement;
    }

    public function label(): string
    {
        return match ($this) {
            self::Question => 'Opens with a question',
            self::HowTo => 'How, why or what',
            self::Number => 'A number or a list',
            self::Contrarian => 'A contrarian take',
            self::Story => 'A personal story',
            self::Statement => 'A plain statement',
        };
    }
}
