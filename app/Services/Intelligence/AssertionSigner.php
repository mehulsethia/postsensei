<?php

declare(strict_types=1);

namespace App\Services\Intelligence;

use App\Enums\Intelligence\Ability;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Signs the short-lived assertion the Intelligence service accepts: a compact HS256 JWT
 * carrying the user, the workspace and the abilities of one call, valid for a minute and
 * usable once (`jti`). Laravel has no JWT helper and the format is three base64url segments
 * and one HMAC, so it is built here rather than through a new dependency.
 */
class AssertionSigner
{
    private const int MIN_SECRET_LENGTH = 32;

    /**
     * @param  list<Ability>  $abilities
     */
    public function sign(User $user, Workspace $workspace, array $abilities): string
    {
        return $this->signFor((string) $user->id, (string) $workspace->id, $abilities);
    }

    /**
     * Signs for ids alone, for a system call about a user or workspace that may already be
     * deleted (the purge after a workspace is deleted).
     *
     * @param  list<Ability>  $abilities
     */
    public function signFor(string $userId, string $workspaceId, array $abilities): string
    {
        $secret = (string) config('intelligence.assertion.secret');

        if (strlen($secret) < self::MIN_SECRET_LENGTH) {
            throw new RuntimeException('INTELLIGENCE_ASSERTION_SECRET must be at least '.self::MIN_SECRET_LENGTH.' characters.');
        }

        $issuedAt = now()->getTimestamp();

        $header = $this->encode(['alg' => 'HS256', 'typ' => 'JWT']);
        $payload = $this->encode([
            'iss' => (string) config('intelligence.assertion.issuer'),
            'aud' => (string) config('intelligence.assertion.audience'),
            'sub' => $userId,
            'wid' => $workspaceId,
            'abl' => array_map(fn (Ability $ability): string => $ability->value, $abilities),
            'iat' => $issuedAt,
            'exp' => $issuedAt + (int) config('intelligence.assertion.ttl'),
            'jti' => (string) Str::uuid(),
        ]);

        $signature = $this->base64Url(hash_hmac('sha256', "{$header}.{$payload}", $secret, true));

        return "{$header}.{$payload}.{$signature}";
    }

    /**
     * @param  array<string, mixed>  $value
     */
    private function encode(array $value): string
    {
        return $this->base64Url(json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
