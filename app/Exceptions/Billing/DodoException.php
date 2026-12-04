<?php

declare(strict_types=1);

namespace App\Exceptions\Billing;

use RuntimeException;
use Throwable;

/**
 * Dodo Payments refused a request or could not be reached. `$errorCode` is Dodo's own
 * (`code` in its error body, https://docs.dodopayments.com/api-reference/introduction),
 * or `unavailable` when the request never got an answer.
 */
class DodoException extends RuntimeException
{
    public const string UNAVAILABLE = 'unavailable';

    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function unavailable(?Throwable $previous = null): self
    {
        return new self(self::UNAVAILABLE, 'Dodo Payments could not be reached.', 0, $previous);
    }

    public static function notConfigured(): self
    {
        return new self('not_configured', 'Dodo Payments is not configured: set DODO_PAYMENTS_API_KEY.');
    }
}
