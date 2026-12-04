<?php

declare(strict_types=1);

namespace App\Support\Billing;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Verifies a Dodo Payments webhook (the Standard Webhooks scheme,
 * https://docs.dodopayments.com/developer-resources/webhooks): an HMAC-SHA256 of
 * `{webhook-id}.{webhook-timestamp}.{raw body}` with the secret (`whsec_` and base64),
 * sent as space-separated `v1,<base64>` entries in `webhook-signature`. A timestamp more
 * than five minutes away is refused, so a captured delivery cannot be replayed later.
 */
final class DodoWebhookSignature
{
    public const int TOLERANCE_SECONDS = 300;

    public static function verify(Request $request, string $secret): bool
    {
        $id = (string) $request->header('webhook-id');
        $timestamp = (string) $request->header('webhook-timestamp');
        $signatures = (string) $request->header('webhook-signature');

        if (blank($secret) || blank($id) || blank($signatures) || ! ctype_digit($timestamp)) {
            return false;
        }

        if (abs(now()->getTimestamp() - (int) $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        $expected = self::sign($secret, $id, (int) $timestamp, $request->getContent());

        return collect(explode(' ', $signatures))
            ->map(fn (string $entry): string => Str::after($entry, 'v1,'))
            ->contains(fn (string $signature): bool => hash_equals($expected, $signature));
    }

    /** The base64 signature Dodo sends for this delivery. */
    public static function sign(string $secret, string $id, int $timestamp, string $body): string
    {
        $key = base64_decode(Str::after($secret, 'whsec_'), true);

        return base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$body}", (string) $key, true));
    }
}
