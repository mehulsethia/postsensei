<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\Ai\AiKeyProblem;
use App\Enums\Ai\AiProvider;
use App\Exceptions\Ai\AiKeyException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Checks a key with its provider before it is saved, and lists the text models it can use.
 * Each provider's model list is the cheapest call that needs a valid key (OpenRouter's list is
 * public, so its key is checked on `/key` first). Nothing is generated, so checking costs
 * nothing.
 */
final class AiKeyVerifier
{
    /** Model ids of other kinds (audio, images, embeddings) in OpenAI's and Gemini's lists. */
    private const array NON_TEXT_MARKERS = ['audio', 'realtime', 'tts', 'transcribe', 'image', 'embedding', 'search', 'moderation', 'dall-e', 'whisper', 'davinci', 'babbage', 'aqa', 'imagen', 'veo', 'learnlm', 'computer-use'];

    /**
     * @return list<string> the text models the key can use, as the provider names them
     *
     * @throws AiKeyException when the provider refuses the key or cannot be reached
     */
    public static function models(AiProvider $provider, string $apiKey): array
    {
        try {
            $models = match ($provider) {
                AiProvider::OpenAi => self::openAiModels($apiKey),
                AiProvider::Anthropic => self::anthropicModels($apiKey),
                AiProvider::Gemini => self::geminiModels($apiKey),
                AiProvider::OpenRouter => self::openRouterModels($apiKey),
            };
        } catch (ConnectionException $exception) {
            throw new AiKeyException(AiKeyProblem::Unavailable, $provider, $exception);
        }

        $models = array_values(array_unique($models));
        sort($models);

        return $models;
    }

    /**
     * The model a new key starts on: the first preferred one it can use, else its first model.
     *
     * @param  list<string>  $models
     */
    public static function defaultModel(AiProvider $provider, array $models): ?string
    {
        foreach ($provider->preferredModels() as $preferred) {
            if (in_array($preferred, $models, true)) {
                return $preferred;
            }
        }

        return $models[0] ?? null;
    }

    /**
     * @return list<string>
     */
    private static function openAiModels(string $apiKey): array
    {
        $response = self::client(AiProvider::OpenAi)->withToken($apiKey)->get('/models');
        self::ensureAccepted(AiProvider::OpenAi, $response);

        return array_values(array_filter(
            array_map(fn (mixed $model): string => (string) data_get($model, 'id'), (array) $response->json('data', [])),
            fn (string $id): bool => self::isOpenAiTextModel($id),
        ));
    }

    private static function isOpenAiTextModel(string $id): bool
    {
        if (! Str::startsWith($id, ['gpt-', 'o1', 'o3', 'o4', 'chatgpt-'])) {
            return false;
        }

        return ! Str::contains($id, self::NON_TEXT_MARKERS);
    }

    /**
     * @return list<string>
     */
    private static function anthropicModels(string $apiKey): array
    {
        $response = self::client(AiProvider::Anthropic)
            ->withHeaders(['x-api-key' => $apiKey, 'anthropic-version' => '2023-06-01'])
            ->get('/models', ['limit' => 100]);
        self::ensureAccepted(AiProvider::Anthropic, $response);

        return array_values(array_filter(
            array_map(fn (mixed $model): string => (string) data_get($model, 'id'), (array) $response->json('data', [])),
        ));
    }

    /**
     * @return list<string>
     */
    private static function geminiModels(string $apiKey): array
    {
        $response = self::client(AiProvider::Gemini)
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->get('/models', ['pageSize' => 1000]);
        self::ensureAccepted(AiProvider::Gemini, $response);

        $models = [];

        foreach ((array) $response->json('models', []) as $model) {
            $id = Str::after((string) data_get($model, 'name'), 'models/');
            $methods = (array) data_get($model, 'supportedGenerationMethods', []);

            if (Str::startsWith($id, 'gemini') && in_array('generateContent', $methods, true) && ! Str::contains($id, self::NON_TEXT_MARKERS)) {
                $models[] = $id;
            }
        }

        return $models;
    }

    /**
     * @return list<string>
     */
    private static function openRouterModels(string $apiKey): array
    {
        $key = self::client(AiProvider::OpenRouter)->withToken($apiKey)->get('/key');
        self::ensureAccepted(AiProvider::OpenRouter, $key);

        $response = self::client(AiProvider::OpenRouter)->get('/models');
        self::ensureAccepted(AiProvider::OpenRouter, $response);

        $models = [];

        foreach ((array) $response->json('data', []) as $model) {
            if (in_array('text', (array) data_get($model, 'architecture.output_modalities', ['text']), true)) {
                $models[] = (string) data_get($model, 'id');
            }
        }

        return array_values(array_filter($models));
    }

    private static function client(AiProvider $provider): PendingRequest
    {
        return Http::baseUrl($provider->apiUrl())->acceptJson()->connectTimeout(5)->timeout(15);
    }

    private static function ensureAccepted(AiProvider $provider, Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $text = mb_strtolower((string) data_get($response->json(), 'error.message', ''));
        $problem = AiProviderFailure::statusProblem($response->status(), $text);

        if ($problem === null || $problem === AiKeyProblem::ModelUnavailable) {
            $problem = AiKeyProblem::Rejected;
        }

        throw new AiKeyException($problem, $provider);
    }
}
