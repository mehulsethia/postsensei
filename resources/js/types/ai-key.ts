export type AiProvider = 'openai' | 'anthropic' | 'gemini' | 'openrouter';

export type AiKeyStatus = 'working' | 'rejected' | 'out_of_credits';

/** A provider Settings > AI offers (`App\Enums\Ai\AiProvider`). */
export interface AiProviderOption {
    value: AiProvider;
    label: string;
    keys_url: string;
}

/** A workspace's key, as `WorkspaceAiKeyResource` sends it: never the key itself. */
export interface WorkspaceAiKey {
    id: string;
    provider: AiProvider;
    provider_label: string;
    key_hint: string;
    model: string;
    available_models: string[];
    is_active: boolean;
    status: AiKeyStatus;
    status_changed_at: string | null;
    last_used_at: string | null;
    created_at: string;
}
