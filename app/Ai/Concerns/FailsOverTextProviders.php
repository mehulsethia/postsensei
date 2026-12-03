<?php

declare(strict_types=1);

namespace App\Ai\Concerns;

/**
 * Lets an agent try several text providers in order. laravel/ai moves on to the next one when a
 * provider answers 429, 402 or 503: the Experiential Labs gateway answers 429 `free_limit_reached`
 * once its free daily allowance is spent, so a chain such as
 * `AI_TEXT_FAILOVER=openai-compatible,openai,anthropic` uses the free tokens first and paid APIs
 * after. Each provider runs its own default text model (`*_TEXT_MODEL`). Without a chain the agent
 * keeps the single default provider (`AI_TEXT_PROVIDER`).
 */
trait FailsOverTextProviders
{
    /**
     * @return list<string>
     */
    public function provider(): array
    {
        $chain = config('ai.text_failover');

        if (blank($chain)) {
            return [config('ai.default')];
        }

        return $chain;
    }
}
