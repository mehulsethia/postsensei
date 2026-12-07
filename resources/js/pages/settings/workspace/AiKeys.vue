<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { IconAi, IconExternalLink } from '@tabler/icons-vue';
import { computed, ref } from 'vue';

import AiKeyController from '@/actions/App/Http/Controllers/App/AiKeyController';
import AddAiKeyDialog from '@/components/ai/AddAiKeyDialog.vue';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
import SettingsListRow from '@/components/settings/SettingsListRow.vue';
import type { BadgeVariants } from '@/components/ui/badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import date from '@/date';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { index as mcpIndex } from '@/routes/app/mcp';
import type {
    AiKeyStatus,
    AiProviderOption,
    WorkspaceAiKey,
} from '@/types/ai-key';

/**
 * Settings > AI: the workspace's own keys for in-app AI (`AiKeyController`). One key is in
 * use at a time; members see which, admins add, switch and remove keys.
 */
const props = defineProps<{
    keys: WorkspaceAiKey[];
    providers: AiProviderOption[];
    canManage: boolean;
    keysRequired: boolean;
}>();

const STATUS_BADGES: Record<AiKeyStatus, BadgeVariants['variant']> = {
    working: 'success',
    rejected: 'destructive-subtle',
    out_of_credits: 'warning',
};

const PROBLEM_STATUSES: readonly AiKeyStatus[] = ['rejected', 'out_of_credits'];

const dialogProvider = ref<AiProviderOption | null>(null);
const dialogOpen = ref(false);
const confirmRemoveModal = ref<InstanceType<typeof ConfirmDeleteModal> | null>(
    null,
);
const removeTitle = ref('');
const removeDescription = ref('');

const keyFor = (provider: AiProviderOption): WorkspaceAiKey | null => {
    const key = props.keys.find((candidate) => {
        return candidate.provider === provider.value;
    });

    if (key === undefined) {
        return null;
    }

    return key;
};

interface ProviderRow {
    provider: AiProviderOption;
    key: WorkspaceAiKey | null;
}

const rows = computed((): ProviderRow[] => {
    return props.providers.map((provider) => {
        return { provider, key: keyFor(provider) };
    });
});

const showActivate = (row: ProviderRow): boolean => {
    if (row.key === null) {
        return false;
    }

    return canActivate(row.key);
};

const addVariant = (row: ProviderRow): 'outline' | 'default' => {
    if (row.key === null) {
        return 'default';
    }

    return 'outline';
};

const openAddDialog = (provider: AiProviderOption): void => {
    dialogProvider.value = provider;
    dialogOpen.value = true;
};

const activate = (key: WorkspaceAiKey): void => {
    router.patch(
        AiKeyController.update.url(key.id),
        { is_active: true },
        { preserveScroll: true },
    );
};

const changeModel = (key: WorkspaceAiKey, model: unknown): void => {
    router.patch(
        AiKeyController.update.url(key.id),
        { model: String(model) },
        { preserveScroll: true },
    );
};

const openRemove = (
    key: WorkspaceAiKey,
    $t: (key: string, replacements?: Record<string, string>) => string,
): void => {
    removeTitle.value = $t('ai_keys.remove_dialog.title', {
        provider: key.provider_label,
    });
    removeDescription.value = removeDescriptionFor(key, $t);
    confirmRemoveModal.value?.open({
        url: AiKeyController.destroy.url(key.id),
    });
};

const removeDescriptionFor = (
    key: WorkspaceAiKey,
    $t: (key: string) => string,
): string => {
    if (key.is_active) {
        return $t('ai_keys.remove_dialog.description_active');
    }

    return $t('ai_keys.remove_dialog.description');
};

const statusHelp = (
    key: WorkspaceAiKey,
    $t: (key: string, replacements?: Record<string, string>) => string,
): string => {
    return $t(`ai_keys.status_help.${key.status}`, {
        provider: key.provider_label,
    });
};

const statusLabel = (
    key: WorkspaceAiKey,
    $t: (key: string) => string,
): string => {
    if (key.is_active && key.status === 'working') {
        return $t('ai_keys.status.active');
    }

    return $t(`ai_keys.status.${key.status}`);
};

const statusBadge = (key: WorkspaceAiKey): BadgeVariants['variant'] => {
    return STATUS_BADGES[key.status];
};

const hasProblem = (key: WorkspaceAiKey): boolean => {
    return PROBLEM_STATUSES.includes(key.status);
};

const canActivate = (key: WorkspaceAiKey): boolean => {
    if (!props.canManage || key.is_active) {
        return false;
    }

    if (key.status === 'rejected') {
        return false;
    }

    return true;
};

const keyLine = (key: WorkspaceAiKey): string => {
    return `••••${key.key_hint}`;
};

const usedLine = (
    key: WorkspaceAiKey,
    $t: (key: string, replacements?: Record<string, string>) => string,
): string => {
    if (key.last_used_at === null) {
        return $t('ai_keys.provider.never_used');
    }

    return $t('ai_keys.provider.last_used', {
        time: date.diffForHumans(key.last_used_at),
    });
};

const addLabel = (row: ProviderRow, $t: (key: string) => string): string => {
    if (row.key === null) {
        return $t('ai_keys.provider.add');
    }

    return $t('ai_keys.provider.replace');
};
</script>

<template>
    <Head :title="$t('ai_keys.page_title')" />

    <SettingsLayout
        :title="$t('ai_keys.page_title')"
        :description="$t('ai_keys.description')"
    >
        <div class="flex flex-col gap-4">
            <div
                class="rounded-xl border border-border bg-card p-4"
                data-testid="ai-keys-intro"
            >
                <p class="text-sm font-emphasis text-foreground">
                    {{ $t('ai_keys.intro.title') }}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ $t('ai_keys.intro.body') }}
                </p>
                <p
                    v-if="!keysRequired"
                    class="mt-1 text-sm text-muted-foreground"
                    data-testid="ai-keys-self-hosted"
                >
                    {{ $t('ai_keys.intro.self_hosted') }}
                </p>
                <p class="mt-3 text-sm text-muted-foreground">
                    {{ $t('ai_keys.intro.mcp') }}
                    <Link
                        :href="mcpIndex.url()"
                        class="font-medium text-primary-text underline-offset-4 hover:underline"
                        data-testid="ai-keys-mcp-link"
                    >
                        {{ $t('ai_keys.intro.mcp_link') }}
                    </Link>
                </p>
                <p
                    v-if="!canManage"
                    class="mt-3 text-sm text-muted-foreground"
                    data-testid="ai-keys-member-note"
                >
                    {{ $t('ai_keys.intro.member') }}
                </p>
            </div>

            <ul class="flex flex-col gap-2">
                <SettingsListRow
                    v-for="row in rows"
                    :key="row.provider.value"
                    :icon="IconAi"
                    :data-testid="`ai-provider-${row.provider.value}`"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <p
                            class="text-sm leading-tight font-emphasis text-foreground"
                        >
                            {{ row.provider.label }}
                        </p>
                        <Badge
                            v-if="row.key"
                            :variant="statusBadge(row.key!)"
                            :data-testid="`ai-key-status-${row.provider.value}`"
                        >
                            {{ statusLabel(row.key!, $t) }}
                        </Badge>
                    </div>

                    <template v-if="row.key">
                        <div
                            class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted-foreground"
                        >
                            <span dir="ltr">{{ keyLine(row.key!) }}</span>
                            <span aria-hidden="true">·</span>
                            <span>{{ usedLine(row.key!, $t) }}</span>
                        </div>
                        <p
                            v-if="hasProblem(row.key!)"
                            class="text-sm text-destructive-text"
                            :data-testid="`ai-key-problem-${row.provider.value}`"
                        >
                            {{ statusHelp(row.key!, $t) }}
                        </p>
                        <label
                            class="mt-1 flex items-center gap-2 text-sm text-muted-foreground"
                        >
                            <span>{{ $t('ai_keys.provider.model') }}</span>
                            <NativeSelect
                                v-if="canManage"
                                :model-value="row.key!.model"
                                class="max-w-72"
                                :data-testid="`ai-key-model-${row.provider.value}`"
                                @update:model-value="
                                    changeModel(row.key!, $event)
                                "
                            >
                                <NativeSelectOption
                                    v-for="model in row.key!.available_models"
                                    :key="model"
                                    :value="model"
                                >
                                    {{ model }}
                                </NativeSelectOption>
                            </NativeSelect>
                            <span v-else class="text-foreground" dir="ltr">{{
                                row.key!.model
                            }}</span>
                        </label>
                    </template>
                    <p v-else class="text-sm text-muted-foreground">
                        {{ $t('ai_keys.provider.not_added') }}
                        <span aria-hidden="true">·</span>
                        <a
                            :href="row.provider.keys_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 text-primary-text underline-offset-4 hover:underline"
                        >
                            {{ $t('ai_keys.provider.get_key') }}
                            <IconExternalLink class="size-3.5" />
                        </a>
                    </p>

                    <template v-if="canManage" #actions>
                        <div class="flex shrink-0 flex-wrap justify-end gap-2">
                            <Button
                                v-if="showActivate(row)"
                                variant="outline"
                                size="sm"
                                :data-testid="`ai-key-activate-${row.provider.value}`"
                                @click="activate(row.key!)"
                            >
                                {{ $t('ai_keys.provider.activate') }}
                            </Button>
                            <Button
                                v-if="row.key"
                                variant="ghost"
                                size="sm"
                                :data-testid="`ai-key-remove-${row.provider.value}`"
                                @click="openRemove(row.key!, $t)"
                            >
                                {{ $t('ai_keys.provider.remove') }}
                            </Button>
                            <Button
                                size="sm"
                                :variant="addVariant(row)"
                                :data-testid="`ai-key-add-${row.provider.value}`"
                                @click="openAddDialog(row.provider)"
                            >
                                {{ addLabel(row, $t) }}
                            </Button>
                        </div>
                    </template>
                </SettingsListRow>
            </ul>
        </div>
    </SettingsLayout>

    <AddAiKeyDialog v-model:open="dialogOpen" :provider="dialogProvider" />

    <ConfirmDeleteModal
        ref="confirmRemoveModal"
        :title="removeTitle"
        :description="removeDescription"
        :action="$t('ai_keys.remove_dialog.confirm')"
        :cancel="$t('common.cancel')"
        action-test-id="ai-key-remove-confirm"
    />
</template>
