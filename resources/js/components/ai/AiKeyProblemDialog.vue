<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useWorkspaceAbilities } from '@/composables/useWorkspaceAbilities';
import {
    aiKeyPrompt,
    closeAiKeyPrompt,
    PROBLEMS_FIXED_IN_SETTINGS,
    type AiKeyProblem,
} from '@/lib/aiKeys';
import { index as aiKeysIndex } from '@/routes/app/ai-keys';
import { index as mcpIndex } from '@/routes/app/mcp';

/**
 * Shown when an in-app AI call could not run on the workspace's own key (lib/aiKeys.ts):
 * what is wrong, why it matters, and the button that fixes it. Someone who cannot change
 * keys is told who can, and gets no button they cannot use.
 */
const { canManageWorkspace } = useWorkspaceAbilities();

const PRIMARY_ACTIONS: Record<AiKeyProblem, string | null> = {
    missing: 'ai_keys.actions.add_key',
    rejected: 'ai_keys.actions.replace_key',
    out_of_credits: 'ai_keys.actions.open_settings',
    model_unavailable: 'ai_keys.actions.choose_model',
    rate_limited: null,
    unavailable: null,
};

const isOpen = computed((): boolean => {
    if (aiKeyPrompt.value === null) {
        return false;
    }

    return true;
});

const providerName = computed((): string => {
    const provider = aiKeyPrompt.value?.provider;

    if (provider) {
        return provider;
    }

    return trans('ai_keys.your_provider');
});

const problem = computed((): AiKeyProblem => {
    if (aiKeyPrompt.value === null) {
        return 'missing';
    }

    return aiKeyPrompt.value.problem;
});

const settingsAction = computed((): string | null => {
    if (!canManageWorkspace.value) {
        return null;
    }

    if (!PROBLEMS_FIXED_IN_SETTINGS.includes(problem.value)) {
        return null;
    }

    return PRIMARY_ACTIONS[problem.value];
});

/** With no key at all, Claude or ChatGPT through MCP is the other way to write. */
const offersMcp = computed((): boolean => {
    if (problem.value === 'missing') {
        return true;
    }

    return false;
});

const dismissKey = computed((): string => {
    if (settingsAction.value === null) {
        return 'ai_keys.actions.ok';
    }

    return 'ai_keys.actions.not_now';
});

const titleKey = computed(() => `ai_keys.problems.${problem.value}.title`);

const bodyKey = computed((): string => {
    if (canManageWorkspace.value) {
        return `ai_keys.problems.${problem.value}.body`;
    }

    return `ai_keys.problems.${problem.value}.member_body`;
});

const onOpenChange = (open: boolean): void => {
    if (!open) {
        closeAiKeyPrompt();
    }
};
</script>

<template>
    <Dialog :open="isOpen" @update:open="onOpenChange">
        <DialogContent class="sm:max-w-md" data-testid="ai-key-problem-dialog">
            <DialogHeader>
                <DialogTitle>
                    {{ $t(titleKey, { provider: providerName }) }}
                </DialogTitle>
                <DialogDescription data-testid="ai-key-problem-body">
                    {{ $t(bodyKey, { provider: providerName }) }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button
                    variant="ghost"
                    data-testid="ai-key-problem-dismiss"
                    @click="closeAiKeyPrompt"
                >
                    {{ $t(dismissKey) }}
                </Button>
                <Button
                    v-if="offersMcp"
                    variant="outline"
                    as-child
                    data-testid="ai-key-problem-mcp"
                >
                    <Link :href="mcpIndex.url()" @click="closeAiKeyPrompt">
                        {{ $t('ai_keys.actions.use_mcp') }}
                    </Link>
                </Button>
                <Button
                    v-if="settingsAction"
                    as-child
                    data-testid="ai-key-problem-settings"
                >
                    <Link :href="aiKeysIndex.url()" @click="closeAiKeyPrompt">
                        {{ $t(settingsAction) }}
                    </Link>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
