<?php

declare(strict_types=1);

namespace App\Support\Inbox;

use App\Enums\Inbox\Intent;
use App\Enums\Inbox\Sentiment;

/**
 * A quick, local guess at what a message wants and how it feels, from its words alone. It only
 * sorts the Inbox; no model reads the message. Claude can read the full text through MCP.
 */
final class Triage
{
    private const string NEGATIVE = '/\b(not working|doesn\'t work|broken|disappointed|terrible|awful|worst|hate|scam|refund|annoying|useless|wrong|problem|issue|bad|afford|expensive|overpriced)\b/iu';

    private const string POSITIVE = '/\b(love|great|amazing|awesome|thanks|thank you|brilliant|beautiful|helpful|fantastic|congrats|congratulations|inspiring|well said|so good|nice|perfect)\b|[❤️🔥👏🙌💯]/iu';

    public static function intent(string $text): Intent
    {
        if (preg_match(self::NEGATIVE, $text) === 1 && preg_match(self::POSITIVE, $text) !== 1) {
            return Intent::Complaint;
        }

        if (str_contains($text, '?')) {
            return Intent::Question;
        }

        if (preg_match(self::POSITIVE, $text) === 1) {
            return Intent::Praise;
        }

        return Intent::Comment;
    }

    public static function sentiment(string $text): Sentiment
    {
        $negative = preg_match(self::NEGATIVE, $text) === 1;
        $positive = preg_match(self::POSITIVE, $text) === 1;

        if ($negative && ! $positive) {
            return Sentiment::Negative;
        }

        if ($positive && ! $negative) {
            return Sentiment::Positive;
        }

        return Sentiment::Neutral;
    }
}
