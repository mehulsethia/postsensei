<?php

declare(strict_types=1);

namespace App\Enums\Ai;

/**
 * The AI providers a workspace can add its own API key for (Settings > AI). Each one is a
 * laravel/ai driver of the same name, and also has an OpenAI-compatible endpoint the
 * Intelligence service calls with the same key (config `ai.workspace_keys.providers`).
 */
enum AiProvider: string
{
    case OpenAi = 'openai';
    case Anthropic = 'anthropic';
    case Gemini = 'gemini';
    case OpenRouter = 'openrouter';

    public function label(): string
    {
        return match ($this) {
            self::OpenAi => 'OpenAI',
            self::Anthropic => 'Anthropic',
            self::Gemini => 'Google Gemini',
            self::OpenRouter => 'OpenRouter',
        };
    }

    /** The laravel/ai driver that talks to this provider. */
    public function driver(): string
    {
        return $this->value;
    }

    /** Base URL of the provider's own API, as laravel/ai calls it. */
    public function apiUrl(): string
    {
        return (string) config("ai.workspace_keys.providers.{$this->value}.api_url");
    }

    /** Base URL of the provider's OpenAI-compatible endpoint, for the Intelligence service. */
    public function compatibleUrl(): string
    {
        return (string) config("ai.workspace_keys.providers.{$this->value}.compatible_url");
    }

    /**
     * Models picked by default, best first; the first one the key can use wins.
     *
     * @return list<string>
     */
    public function preferredModels(): array
    {
        return (array) config("ai.workspace_keys.providers.{$this->value}.preferred_models", []);
    }

    /** Where the user creates a key for this provider. */
    public function keysUrl(): string
    {
        return (string) config("ai.workspace_keys.providers.{$this->value}.keys_url");
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $provider): string => $provider->value, self::cases());
    }
}
