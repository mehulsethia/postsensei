<script setup lang="ts">
import { computed } from 'vue';

import date from '@/date';
import { personName } from '@/lib/brandBrain';
import type { BrandEntry } from '@/types/brand-brain';

/** Who supplied an entry version, who approved it, when, and from where. */
const props = defineProps<{
    entry: BrandEntry;
    people: Record<string, string>;
}>();

const supplied = computed(
    (): string =>
        `Added by ${personName(props.people, props.entry.supplied_by)} on ${date.formatDateTime(props.entry.created_at)}`,
);

const approval = computed((): string => {
    if (props.entry.approved_by === null) {
        return 'Not confirmed yet';
    }

    return `Confirmed by ${personName(props.people, props.entry.approved_by)}`;
});

const source = computed((): string | null => {
    if (props.entry.source_reference === null) {
        return null;
    }

    return `Source: ${props.entry.source_reference}`;
});
</script>

<template>
    <p
        class="text-xs text-muted-foreground"
        data-testid="brand-entry-provenance"
    >
        {{ supplied }} · {{ approval }}
        <template v-if="source"> · {{ source }}</template>
    </p>
</template>
