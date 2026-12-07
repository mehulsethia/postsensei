import { http } from '@inertiajs/vue3';
import { ref } from 'vue';

import { filled, isString } from '@/lib/helpers';

/**
 * Why an in-app AI call could not run on the workspace's own key (`App\Enums\Ai\AiKeyProblem`).
 * Every AI endpoint answers such a failure with `ai_key_problem`, and this module turns it into
 * the prompt `AiKeyProblemDialog` shows (what is wrong, why, and the button that fixes it), on
 * top of the inline error the feature already shows.
 */
export const AI_KEY_PROBLEMS = [
    'missing',
    'rejected',
    'out_of_credits',
    'rate_limited',
    'model_unavailable',
    'unavailable',
] as const;

export type AiKeyProblem = (typeof AI_KEY_PROBLEMS)[number];

/** Problems an admin fixes in Settings > AI, so their prompt links there. */
export const PROBLEMS_FIXED_IN_SETTINGS: readonly AiKeyProblem[] = [
    'missing',
    'rejected',
    'out_of_credits',
    'model_unavailable',
];

export interface AiKeyPrompt {
    problem: AiKeyProblem;
    provider: string | null;
}

export const aiKeyPrompt = ref<AiKeyPrompt | null>(null);

const isProblem = (value: unknown): value is AiKeyProblem => {
    if (!isString(value)) {
        return false;
    }

    return (AI_KEY_PROBLEMS as readonly string[]).includes(value);
};

/** The AI key problem a failed response carries, or null for any other failure. */
export const aiKeyProblemFrom = (data: unknown): AiKeyPrompt | null => {
    let body: unknown = data;

    if (isString(data)) {
        try {
            body = JSON.parse(data);
        } catch {
            return null;
        }
    }

    if (body === null || typeof body !== 'object') {
        return null;
    }

    const { ai_key_problem: problem, ai_provider: provider } = body as {
        ai_key_problem?: unknown;
        ai_provider?: unknown;
    };

    if (!isProblem(problem)) {
        return null;
    }

    if (isString(provider) && filled(provider)) {
        return { problem, provider };
    }

    return { problem, provider: null };
};

export const closeAiKeyPrompt = (): void => {
    aiKeyPrompt.value = null;
};

let listening = false;

/** Opens the prompt whenever any request of the page fails on the workspace's AI key. */
export const listenForAiKeyProblems = (): void => {
    if (listening) {
        return;
    }

    listening = true;

    http.onError((error) => {
        if (!('response' in error)) {
            return;
        }

        const prompt = aiKeyProblemFrom(error.response.data);

        if (prompt !== null) {
            aiKeyPrompt.value = prompt;
        }
    });
};
