<?php

declare(strict_types=1);

namespace App\Exceptions\Ai;

use App\Enums\Ai\AiKeyProblem;
use App\Enums\Ai\AiProvider;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * An in-app AI call that could not run on the workspace's own key. Controllers answer it with
 * `toArray()` (status 422, or 429 for a rate limit), which the front end turns into the
 * matching prompt: add a key, replace it, top it up, pick another model, or wait.
 */
class AiKeyException extends RuntimeException
{
    public function __construct(
        public readonly AiKeyProblem $problem,
        public readonly ?AiProvider $provider = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct(__("ai_keys.problems.{$problem->value}.title", ['provider' => $provider?->label() ?? __('ai_keys.your_provider')]), 0, $previous);
    }

    public static function missing(): self
    {
        return new self(AiKeyProblem::Missing);
    }

    public function status(): int
    {
        if ($this->problem === AiKeyProblem::RateLimited) {
            return Response::HTTP_TOO_MANY_REQUESTS;
        }

        return Response::HTTP_UNPROCESSABLE_ENTITY;
    }

    /**
     * The JSON body every AI endpoint answers with, read by `lib/aiKeys.ts`.
     *
     * @return array{message: string, ai_key_problem: string, ai_provider: string|null}
     */
    public function toArray(): array
    {
        return [
            'message' => $this->getMessage(),
            'ai_key_problem' => $this->problem->value,
            'ai_provider' => $this->provider?->label(),
        ];
    }
}
