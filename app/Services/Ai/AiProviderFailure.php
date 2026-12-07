<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\Ai\AiKeyProblem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Throwable;

/**
 * Reads a failed provider call into the problem the user is told about. laravel/ai turns 429,
 * 402 and 503 into its own exceptions and lets every other HTTP error through as the client's
 * `RequestException`; the four providers answer a bad key with 401 or 403 (Gemini: 400
 * `API_KEY_INVALID`), a missing model with 404 (or a 400 naming the model), and an empty
 * balance with 402 (OpenRouter) or a 429 `insufficient_quota` (OpenAI).
 */
final class AiProviderFailure
{
    /** Phrases a provider uses for a spent balance, matched in lower case. */
    private const array OUT_OF_CREDIT_PHRASES = ['insufficient_quota', 'quota', 'credit balance', 'insufficient credits', 'billing'];

    /** Phrases of a refused key. */
    private const array REJECTED_KEY_PHRASES = ['api key not valid', 'api_key_invalid', 'invalid api key', 'invalid x-api-key', 'incorrect api key'];

    /** Phrases of a model the key cannot use. */
    private const array MODEL_PHRASES = ['model_not_found', 'not_found_error', 'does not exist', 'is not a valid model', 'no endpoints found', 'model'];

    public static function problemFor(Throwable $exception): ?AiKeyProblem
    {
        $response = self::response($exception);
        $text = self::errorText($response);

        if ($exception instanceof InsufficientCreditsException) {
            return AiKeyProblem::OutOfCredits;
        }

        if ($exception instanceof RateLimitedException) {
            return self::rateLimitProblem($text);
        }

        if ($exception instanceof ProviderOverloadedException) {
            return AiKeyProblem::Unavailable;
        }

        if (self::causedBy($exception, ConnectionException::class)) {
            return AiKeyProblem::Unavailable;
        }

        if ($response === null) {
            return null;
        }

        return self::statusProblem($response->status(), $text);
    }

    public static function statusProblem(int $status, string $text): ?AiKeyProblem
    {
        if (in_array($status, [401, 403], true)) {
            return AiKeyProblem::Rejected;
        }

        if ($status === 402) {
            return AiKeyProblem::OutOfCredits;
        }

        if ($status === 429) {
            return self::rateLimitProblem($text);
        }

        if ($status === 404) {
            return AiKeyProblem::ModelUnavailable;
        }

        if ($status === 400) {
            return self::badRequestProblem($text);
        }

        if ($status >= 500) {
            return AiKeyProblem::Unavailable;
        }

        return null;
    }

    private static function rateLimitProblem(string $text): AiKeyProblem
    {
        if (self::mentions($text, self::OUT_OF_CREDIT_PHRASES)) {
            return AiKeyProblem::OutOfCredits;
        }

        return AiKeyProblem::RateLimited;
    }

    private static function badRequestProblem(string $text): ?AiKeyProblem
    {
        if (self::mentions($text, self::REJECTED_KEY_PHRASES)) {
            return AiKeyProblem::Rejected;
        }

        if (self::mentions($text, self::OUT_OF_CREDIT_PHRASES)) {
            return AiKeyProblem::OutOfCredits;
        }

        if (self::mentions($text, self::MODEL_PHRASES)) {
            return AiKeyProblem::ModelUnavailable;
        }

        return null;
    }

    /**
     * @param  list<string>  $phrases
     */
    private static function mentions(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if (str_contains($text, $phrase)) {
                return true;
            }
        }

        return false;
    }

    /** The provider's error code, type and message, lower case, for matching phrases. */
    private static function errorText(?Response $response): string
    {
        if ($response === null) {
            return '';
        }

        return mb_strtolower(implode(' ', array_filter([
            (string) data_get($response->json(), 'error.code', ''),
            (string) data_get($response->json(), 'error.type', ''),
            (string) data_get($response->json(), 'error.status', ''),
            (string) data_get($response->json(), 'error.message', ''),
        ])));
    }

    private static function response(Throwable $exception): ?Response
    {
        $current = $exception;

        while ($current !== null) {
            if ($current instanceof RequestException) {
                return $current->response;
            }

            $current = $current->getPrevious();
        }

        return null;
    }

    /**
     * @param  class-string<Throwable>  $class
     */
    private static function causedBy(Throwable $exception, string $class): bool
    {
        $current = $exception;

        while ($current !== null) {
            if ($current instanceof $class) {
                return true;
            }

            $current = $current->getPrevious();
        }

        return false;
    }
}
