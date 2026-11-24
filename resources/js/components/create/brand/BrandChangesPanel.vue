<script setup lang="ts">
import { computed } from 'vue';

import { Badge } from '@/components/ui/badge';
import date from '@/date';
import { kindLabel, personName } from '@/lib/brandBrain';
import { filled } from '@/lib/helpers';
import type {
    BrandChanges,
    BrandEntry,
    BrandEvent,
    Generation,
    KindOption,
} from '@/types/brand-brain';

/** What changed in the Brand Brain, and the drafts generated from it. */
const props = defineProps<{
    changes: BrandChanges | null;
    generations: Generation[];
    kinds: KindOption[];
    people: Record<string, string>;
}>();

const versions = computed((): BrandEntry[] => {
    if (props.changes === null) {
        return [];
    }

    return props.changes.versions;
});

const events = computed((): BrandEvent[] => {
    if (props.changes === null) {
        return [];
    }

    return props.changes.events;
});

const hasGenerations = computed((): boolean => filled(props.generations));

const versionAction = (version: BrandEntry): string => {
    if (version.version === 1) {
        return 'added';
    }

    if (version.source_type === 'correction') {
        return 'corrected';
    }

    if (version.status === 'archived') {
        return 'archived';
    }

    return 'revised';
};

const versionLine = (version: BrandEntry): string =>
    `${personName(props.people, version.supplied_by)} ${versionAction(version)} ${kindLabel(props.kinds, version.kind).toLowerCase()} “${version.title}” (v${version.version})`;

const eventLine = (event: BrandEvent): string =>
    `${personName(props.people, event.actor_id)} ${event.action} the brand`;

const when = (value: string): string => date.formatDateTime(value);

const generationTitle = (generation: Generation): string => {
    if (generation.output === null) {
        return 'Draft could not be generated';
    }

    return generation.output.hook;
};

const generationLine = (generation: Generation): string =>
    `${generation.context.length} entries in context · ${generation.task} v${generation.task_version} · ${generation.model}`;

const statusVariant = (
    generation: Generation,
): 'success' | 'destructive-subtle' | 'secondary' => {
    if (generation.status === 'succeeded') {
        return 'success';
    }

    if (generation.status === 'failed') {
        return 'destructive-subtle';
    }

    return 'secondary';
};
</script>

<template>
    <div class="grid gap-6 lg:grid-cols-2">
        <section
            class="space-y-3 rounded-lg border bg-card p-5"
            data-testid="brand-changes"
        >
            <h3 class="font-medium">Changes</h3>
            <ol class="space-y-3 text-sm">
                <li
                    v-for="version in versions"
                    :key="version.id"
                    class="space-y-0.5"
                >
                    <p>{{ versionLine(version) }}</p>
                    <p
                        v-if="version.change_reason"
                        class="text-muted-foreground"
                    >
                        “{{ version.change_reason }}”
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ when(version.created_at) }}
                    </p>
                </li>
                <li v-for="event in events" :key="event.id" class="space-y-0.5">
                    <p>{{ eventLine(event) }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ when(event.created_at) }}
                    </p>
                </li>
            </ol>
        </section>

        <section
            class="space-y-3 rounded-lg border bg-card p-5"
            data-testid="brand-generations"
        >
            <h3 class="font-medium">Recent drafts</h3>
            <p v-if="!hasGenerations" class="text-sm text-muted-foreground">
                No drafts generated from this brand yet.
            </p>
            <ol v-else class="space-y-3 text-sm">
                <li
                    v-for="generation in generations"
                    :key="generation.id"
                    class="space-y-1"
                >
                    <div class="flex items-center gap-2">
                        <Badge :variant="statusVariant(generation)">{{
                            generation.status
                        }}</Badge>
                        <span class="line-clamp-1">{{
                            generationTitle(generation)
                        }}</span>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ generationLine(generation) }} ·
                        {{ when(generation.created_at) }}
                    </p>
                </li>
            </ol>
        </section>
    </div>
</template>
