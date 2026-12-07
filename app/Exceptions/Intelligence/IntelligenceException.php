<?php

declare(strict_types=1);

namespace App\Exceptions\Intelligence;

use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * A failed call to the Intelligence service, carrying the service's stable error code.
 * `unavailable` means the service could not be reached or answered with a server error.
 */
class IntelligenceException extends RuntimeException
{
    public const string UNAVAILABLE = 'unavailable';

    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status,
        public readonly array $details = [],
        public readonly ?string $requestId = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function unavailable(?string $requestId = null, ?Throwable $previous = null): self
    {
        return new self(
            self::UNAVAILABLE,
            "The Brand Brain service isn't running. Start it with ./dev start and try again.",
            Response::HTTP_SERVICE_UNAVAILABLE,
            [],
            $requestId,
            $previous,
        );
    }

    public function isUnavailable(): bool
    {
        return $this->errorCode === self::UNAVAILABLE;
    }

    public function isValidation(): bool
    {
        return $this->errorCode === 'validation_failed';
    }

    /**
     * Field errors of a validation failure, keyed by the request field they belong to.
     *
     * @return array<string, string>
     */
    public function fieldErrors(): array
    {
        $errors = [];

        foreach ((array) data_get($this->details, 'issues', []) as $issue) {
            $field = (string) data_get($issue, 'path');

            if ($field === '' || array_key_exists($field, $errors)) {
                continue;
            }

            $errors[$field] = (string) data_get($issue, 'message');
        }

        return $errors;
    }

    /** Service error codes with a message of their own in `brand_brain.errors`. */
    private const array TRANSLATED_CODES = [
        self::UNAVAILABLE,
        'brand_archived',
        'budget_exceeded',
        'generation_failed',
        'generation_in_progress',
        'rate_limited',
        'version_conflict',
    ];

    /**
     * The message shown to the user, in their language for the codes people meet; any other
     * code keeps the plain English the service wrote.
     */
    public function userMessage(): string
    {
        if (in_array($this->errorCode, self::TRANSLATED_CODES, true)) {
            return __("brand_brain.errors.{$this->errorCode}");
        }

        return $this->getMessage();
    }
}
