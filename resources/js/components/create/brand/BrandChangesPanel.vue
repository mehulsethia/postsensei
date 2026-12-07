<script setup lang="ts">
import { computed } from 'vue';

import { Badge } from '@/components/ui/badge';
import date from '@/date';
import { kindLabel, personName, type Translate } from '@/lib/brandBrain';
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

const versionLine = (version: BrandEntry, $t: Translate): string => {
    return $t(`brand_brain.changes.version.${versionAction(version)}`, {
        person: personName(props.people, version.supplied_by, $t),
        kind: kindLabel(props.kinds, version.kind),
        title: version.title,
        version: String(version.version),
    });
};

const eventLine = (event: BrandEvent, $t: Translate): string => {
    return $t(`brand_brain.changes.event.${event.action}`, {
        person: personName(props.people, event.actor_id, $t),
    });
};

const when = (value: string): string => date.formatDateTime(value);

const generationTitle = (generation: Generation, $t: Translate): string => {
    if (generation.output === null) {
        return $t('brand_brain.changes.draft_failed');
    }

    return generation.output.hook;
};

const generationLine = (generation: Generation, $t: Translate): string => {
    const entries = $t('brand_brain.changes.entries_in_context', {
        count: String(generation.context.length),
    });

    return `${entries} · ${generation.task} v${generation.task_version} · ${generation.model}`;
};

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
            <h3 class="font-medium">
                {{ $t('brand_brain.changes.title') }}
            </h3>
            <ol class="space-y-3 text-sm">
                <li
                    v-for="version in versions"
                    :key="version.id"
                    class="space-y-0.5"
                >
                    <p>{{ versionLine(version, $t) }}</p>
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
                    <p>{{ eventLine(event, $t) }}</p>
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
            <h3 class="font-medium">
                {{ $t('brand_brain.changes.recent_drafts') }}
            </h3>
            <p v-if="!hasGenerations" class="text-sm text-muted-foreground">
                {{ $t('brand_brain.changes.no_drafts') }}
            </p>
            <ol v-else class="space-y-3 text-sm">
                <li
                    v-for="generation in generations"
                    :key="generation.id"
                    class="space-y-1"
                >
                    <div class="flex items-center gap-2">
                        <Badge :variant="statusVariant(generation)">{{
                            $t(`brand_brain.statuses.${generation.status}`)
                        }}</Badge>
                        <span class="line-clamp-1">{{
                            generationTitle(generation, $t)
                        }}</span>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ generationLine(generation, $t) }} ·
                        {{ when(generation.created_at) }}
                    </p>
                </li>
            </ol>
        </section>
    </div>
</template>
