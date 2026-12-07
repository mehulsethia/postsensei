<?php

declare(strict_types=1);

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default AI Provider Names
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the AI providers below should be the
    | default for AI operations when no explicit provider is provided
    | for the operation. This should be any provider defined below.
    |
    */

    'default' => env('AI_TEXT_PROVIDER', 'openai'),
    'default_for_audio' => env('AI_AUDIO_PROVIDER', 'openai'),
    'default_for_transcription' => env('AI_TRANSCRIPTION_PROVIDER', 'openai'),
    'default_for_embeddings' => env('AI_EMBEDDINGS_PROVIDER', 'openai'),
    'default_for_reranking' => env('AI_RERANKING_PROVIDER', 'cohere'),

    /*
    |--------------------------------------------------------------------------
    | Text Provider Failover
    |--------------------------------------------------------------------------
    |
    | Comma-separated text providers the app's agents try in order, moving on
    | when one answers 429, 402 or 503 (App\Ai\Concerns\FailsOverTextProviders).
    | Empty means the single default text provider above.
    |
    */

    'text_failover' => Str::of((string) env('AI_TEXT_FAILOVER', ''))
        ->explode(',')
        ->map(fn (string $provider): string => trim($provider))
        ->filter()
        ->values()
        ->all(),

    /*
    |--------------------------------------------------------------------------
    | Workspace AI Keys
    |--------------------------------------------------------------------------
    |
    | Every in-app AI feature runs on the API key the workspace added in
    | Settings > AI (App\Models\WorkspaceAiKey). When `required` is true a
    | workspace without a key gets no in-app AI, and the app's own keys above
    | are never used for it: PostSensei Cloud sets this (founder decision
    | December 6, 2026). A self-hosted install defaults to false, so its own
    | keys keep serving workspaces that did not add one.
    |
    | Each provider lists the URL laravel/ai calls, the OpenAI-compatible URL
    | the Intelligence service calls with the same key, the models picked by
    | default (the first one the key can use wins) and where keys are made.
    |
    */

    'workspace_keys' => [
        'required' => (bool) env('AI_WORKSPACE_KEYS_REQUIRED', ! env('SELF_HOSTED', true)),

        'providers' => [
            'openai' => [
                'api_url' => env('AI_KEYS_OPENAI_URL', 'https://api.openai.com/v1'),
                'compatible_url' => env('AI_KEYS_OPENAI_URL', 'https://api.openai.com/v1'),
                'preferred_models' => ['gpt-6-luna', 'gpt-5-mini', 'gpt-4.1-mini'],
                'keys_url' => 'https://platform.openai.com/api-keys',
            ],
            'anthropic' => [
                'api_url' => env('AI_KEYS_ANTHROPIC_URL', 'https://api.anthropic.com/v1'),
                'compatible_url' => env('AI_KEYS_ANTHROPIC_URL', 'https://api.anthropic.com/v1'),
                'preferred_models' => ['claude-sonnet-5-5', 'claude-haiku-5-5', 'claude-opus-5-5'],
                'keys_url' => 'https://console.anthropic.com/settings/keys',
            ],
            'gemini' => [
                'api_url' => env('AI_KEYS_GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta'),
                'compatible_url' => env('AI_KEYS_GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta').'/openai',
                'preferred_models' => ['gemini-3-flash', 'gemini-2.5-flash', 'gemini-2.5-pro'],
                'keys_url' => 'https://aistudio.google.com/apikey',
            ],
            'openrouter' => [
                'api_url' => env('AI_KEYS_OPENROUTER_URL', 'https://openrouter.ai/api/v1'),
                'compatible_url' => env('AI_KEYS_OPENROUTER_URL', 'https://openrouter.ai/api/v1'),
                'preferred_models' => ['anthropic/claude-sonnet-5-5', 'openai/gpt-6-luna', 'google/gemini-2.5-flash'],
                'keys_url' => 'https://openrouter.ai/settings/keys',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Caching
    |--------------------------------------------------------------------------
    |
    | Below you may configure caching strategies for AI related operations
    | such as embedding generation. You are free to adjust these values
    | based on your application's available caching stores and needs.
    |
    */

    'caching' => [
        'embeddings' => [
            'cache' => false,
            'store' => env('CACHE_STORE', 'database'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Providers
    |--------------------------------------------------------------------------
    |
    | Below are each of your AI providers defined for this application. Each
    | represents an AI provider and API key combination which can be used
    | to perform tasks like text and audio creation via agents.
    |
    */

    'providers' => [
        'anthropic' => [
            'driver' => 'anthropic',
            'key' => env('ANTHROPIC_API_KEY'),
            'url' => env('ANTHROPIC_URL', 'https://api.anthropic.com/v1'),
            'models' => [
                'text' => ['default' => env('ANTHROPIC_TEXT_MODEL')],
            ],
        ],

        'azure' => [
            'driver' => 'azure',
            'key' => env('AZURE_OPENAI_API_KEY'),
            'url' => env('AZURE_OPENAI_URL'),
            'api_version' => env('AZURE_OPENAI_API_VERSION', '2025-04-01-preview'),
            'deployment' => env('AZURE_OPENAI_DEPLOYMENT', 'gpt-4o'),
            'embedding_deployment' => env('AZURE_OPENAI_EMBEDDING_DEPLOYMENT', 'text-embedding-3-small'),
            'store' => env('AZURE_OPENAI_STORE', true),
        ],

        'bedrock' => [
            'driver' => 'bedrock',
            'region' => env('AWS_BEDROCK_REGION', 'us-east-1'),
            'key' => env('AWS_BEARER_TOKEN_BEDROCK'),
            'access_key_id' => env('AWS_ACCESS_KEY_ID'),
            'secret_access_key' => env('AWS_SECRET_ACCESS_KEY'),
            'session_token' => env('AWS_SESSION_TOKEN'),
            'use_default_credential_provider' => env('AWS_USE_DEFAULT_CREDENTIALS', true),
            'assume_role' => [
                'arn' => env('AWS_BEDROCK_ASSUME_ROLE_ARN'),
                'session_name' => env('AWS_BEDROCK_ASSUME_ROLE_SESSION_NAME'),
                'duration_seconds' => env('AWS_BEDROCK_ASSUME_ROLE_DURATION_SECONDS'),
                'external_id' => env('AWS_BEDROCK_ASSUME_ROLE_EXTERNAL_ID'),
            ],
            'models' => [
                'text' => ['default' => env('AWS_BEDROCK_TEXT_MODEL')],
                'embeddings' => ['default' => env('AWS_BEDROCK_EMBEDDINGS_MODEL')],
            ],
        ],

        'cohere' => [
            'driver' => 'cohere',
            'key' => env('COHERE_API_KEY'),
            'models' => [
                'embeddings' => ['default' => env('COHERE_EMBEDDINGS_MODEL')],
                'reranking' => ['default' => env('COHERE_RERANKING_MODEL')],
            ],
        ],

        'deepseek' => [
            'driver' => 'deepseek',
            'key' => env('DEEPSEEK_API_KEY'),
            'models' => [
                'text' => ['default' => env('DEEPSEEK_TEXT_MODEL')],
            ],
        ],

        'eleven' => [
            'driver' => 'eleven',
            'key' => env('ELEVENLABS_API_KEY'),
            'models' => [
                'audio' => ['default' => env('ELEVENLABS_AUDIO_MODEL')],
                'transcription' => ['default' => env('ELEVENLABS_TRANSCRIPTION_MODEL')],
            ],
        ],

        'gemini' => [
            'driver' => 'gemini',
            'key' => env('GEMINI_API_KEY'),
            'url' => env('GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta/'),
            'models' => [
                'text' => ['default' => env('GEMINI_TEXT_MODEL')],
                'audio' => ['default' => env('GEMINI_AUDIO_MODEL')],
                'transcription' => ['default' => env('GEMINI_TRANSCRIPTION_MODEL')],
                'embeddings' => ['default' => env('GEMINI_EMBEDDINGS_MODEL')],
            ],
        ],

        'groq' => [
            'driver' => 'groq',
            'key' => env('GROQ_API_KEY'),
            'models' => [
                'text' => ['default' => env('GROQ_TEXT_MODEL')],
            ],
        ],

        'jina' => [
            'driver' => 'jina',
            'key' => env('JINA_API_KEY'),
            'models' => [
                'embeddings' => ['default' => env('JINA_EMBEDDINGS_MODEL')],
                'reranking' => ['default' => env('JINA_RERANKING_MODEL')],
            ],
        ],

        'mistral' => [
            'driver' => 'mistral',
            'key' => env('MISTRAL_API_KEY'),
            'models' => [
                'text' => ['default' => env('MISTRAL_TEXT_MODEL')],
                'transcription' => ['default' => env('MISTRAL_TRANSCRIPTION_MODEL')],
                'embeddings' => ['default' => env('MISTRAL_EMBEDDINGS_MODEL')],
            ],
        ],

        'ollama' => [
            'driver' => 'ollama',
            'key' => env('OLLAMA_API_KEY', ''),
            'url' => env('OLLAMA_URL', 'http://localhost:11434'),
            'models' => [
                'text' => ['default' => env('OLLAMA_TEXT_MODEL')],
                'embeddings' => ['default' => env('OLLAMA_EMBEDDINGS_MODEL')],
            ],
        ],

        'openai' => [
            'driver' => 'openai',
            'key' => env('OPENAI_API_KEY'),
            'url' => env('OPENAI_URL', 'https://api.openai.com/v1'),
            'store' => env('OPENAI_STORE', true),
            'models' => [
                'text' => ['default' => env('OPENAI_TEXT_MODEL')],
                'audio' => ['default' => env('OPENAI_AUDIO_MODEL')],
                'transcription' => ['default' => env('OPENAI_TRANSCRIPTION_MODEL')],
                'embeddings' => ['default' => env('OPENAI_EMBEDDINGS_MODEL')],
            ],
        ],

        'openai-compatible' => [
            'driver' => 'openai-compatible',
            'url' => env('OPENAI_COMPATIBLE_URL'),
            'key' => env('OPENAI_COMPATIBLE_API_KEY'),
            'models' => [
                'text' => ['default' => env('OPENAI_COMPATIBLE_TEXT_MODEL')],
                'embeddings' => ['default' => env('OPENAI_COMPATIBLE_EMBEDDINGS_MODEL')],
            ],
        ],

        'openrouter' => [
            'driver' => 'openrouter',
            'key' => env('OPENROUTER_API_KEY'),
            'models' => [
                'text' => ['default' => env('OPENROUTER_TEXT_MODEL')],
                'audio' => ['default' => env('OPENROUTER_AUDIO_MODEL')],
                'transcription' => ['default' => env('OPENROUTER_TRANSCRIPTION_MODEL')],
                'embeddings' => ['default' => env('OPENROUTER_EMBEDDINGS_MODEL')],
            ],
        ],

        'voyageai' => [
            'driver' => 'voyageai',
            'key' => env('VOYAGEAI_API_KEY'),
            'models' => [
                'embeddings' => ['default' => env('VOYAGEAI_EMBEDDINGS_MODEL')],
                'reranking' => ['default' => env('VOYAGEAI_RERANKING_MODEL')],
            ],
        ],

        'xai' => [
            'driver' => 'xai',
            'key' => env('XAI_API_KEY'),
            'models' => [
                'text' => ['default' => env('XAI_TEXT_MODEL')],
            ],
        ],
    ],
];
