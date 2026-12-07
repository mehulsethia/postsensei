<script setup lang="ts">
import {
    IconArchive,
    IconArchiveOff,
    IconHistory,
    IconPencil,
} from '@tabler/icons-vue';
import { computed } from 'vue';

import BrandEntryProvenance from '@/components/create/brand/BrandEntryProvenance.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { kindLabel } from '@/lib/brandBrain';
import { filled } from '@/lib/helpers';
import type { BrandEntry, KindOption } from '@/types/brand-brain';

const props = defineProps<{
    entry: BrandEntry;
    kinds: KindOption[];
    people: Record<string, string>;
    canManage: boolean;
}>();

const emit = defineEmits<{
    edit: [entry: BrandEntry];
    history: [entry: BrandEntry];
    toggleArchive: [entry: BrandEntry];
}>();

const label = computed((): string => kindLabel(props.kinds, props.entry.kind));
const isArchived = computed((): boolean => props.entry.status === 'archived');
const isUnverified = computed(
    (): boolean => props.entry.verification === 'unverified',
);
const isPrivate = computed(
    (): boolean => props.entry.sensitivity === 'private',
);
const isCorrected = computed(
    (): boolean => props.entry.source_type === 'correction',
);
const terms = computed((): string[] => props.entry.attributes.terms ?? []);
const hasTerms = computed((): boolean => filled(terms.value));
const versionLabel = computed((): string => `v${props.entry.version}`);

const archiveLabel = computed((): string => {
    if (isArchived.value) {
        return 'brand_brain.entry.restore';
    }

    return 'brand_brain.entry.archive';
});

const cardClass = computed((): string => {
    if (isArchived.value) {
        return 'opacity-60';
    }

    return '';
});

const edit = (): void => {
    emit('edit', props.entry);
};

const showHistory = (): void => {
    emit('history', props.entry);
};

const toggleArchive = (): void => {
    emit('toggleArchive', props.entry);
};
</script>

<template>
    <article
        class="space-y-2 rounded-lg border bg-card p-4"
        :class="cardClass"
        :data-testid="`brand-entry-${entry.entry_id}`"
    >
        <div class="flex flex-wrap items-center gap-2">
            <Badge variant="secondary">{{ label }}</Badge>
            <span class="text-xs text-muted-foreground">{{
                versionLabel
            }}</span>
            <Badge v-if="isUnverified" variant="destructive-subtle">{{
                $t('brand_brain.entry.unconfirmed')
            }}</Badge>
            <Badge v-if="isPrivate" variant="info">{{
                $t('brand_brain.entry.private')
            }}</Badge>
            <Badge v-if="isCorrected" variant="info">{{
                $t('brand_brain.entry.corrected')
            }}</Badge>
            <Badge v-if="isArchived" variant="secondary">{{
                $t('brand_brain.page.archived')
            }}</Badge>
        </div>

        <h4 class="font-medium">{{ entry.title }}</h4>
        <p
            v-if="entry.body"
            class="line-clamp-4 text-sm whitespace-pre-line text-muted-foreground"
        >
            {{ entry.body }}
        </p>
        <div v-if="hasTerms" class="flex flex-wrap gap-1">
            <Badge v-for="term in terms" :key="term" variant="secondary">{{
                term
            }}</Badge>
        </div>

        <BrandEntryProvenance :entry="entry" :people="people" />

        <div class="flex flex-wrap gap-1 pt-1">
            <Button
                variant="ghost"
                size="sm"
                :data-testid="`brand-entry-history-${entry.entry_id}`"
                @click="showHistory"
            >
                <IconHistory class="size-4" />
                {{ $t('brand_brain.entry.history') }}
            </Button>
            <template v-if="canManage">
                <Button
                    v-if="!isArchived"
                    variant="ghost"
                    size="sm"
                    :data-testid="`brand-entry-edit-${entry.entry_id}`"
                    @click="edit"
                >
                    <IconPencil class="size-4" />
                    {{ $t('brand_brain.entry.edit') }}
                </Button>
                <Button
                    variant="ghost"
                    size="sm"
                    :data-testid="`brand-entry-archive-${entry.entry_id}`"
                    @click="toggleArchive"
                >
                    <IconArchiveOff v-if="isArchived" class="size-4" />
                    <IconArchive v-else class="size-4" />
                    {{ $t(archiveLabel) }}
                </Button>
            </template>
        </div>
    </article>
</template>
