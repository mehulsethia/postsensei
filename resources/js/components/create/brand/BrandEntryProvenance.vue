<script setup lang="ts">
import date from '@/date';
import { personName, type Translate } from '@/lib/brandBrain';
import type { BrandEntry } from '@/types/brand-brain';

/** Who supplied an entry version, who approved it, when, and from where. */
const props = defineProps<{
    entry: BrandEntry;
    people: Record<string, string>;
}>();

const supplied = ($t: Translate): string => {
    return $t('brand_brain.provenance.added_by', {
        person: personName(props.people, props.entry.supplied_by, $t),
        date: date.formatDateTime(props.entry.created_at),
    });
};

const approval = ($t: Translate): string => {
    if (props.entry.approved_by === null) {
        return $t('brand_brain.provenance.not_confirmed');
    }

    return $t('brand_brain.provenance.confirmed_by', {
        person: personName(props.people, props.entry.approved_by, $t),
    });
};

const source = ($t: Translate): string => {
    return $t('brand_brain.provenance.source', {
        source: String(props.entry.source_reference),
    });
};
</script>

<template>
    <p
        class="text-xs text-muted-foreground"
        data-testid="brand-entry-provenance"
    >
        {{ supplied($t) }} · {{ approval($t) }}
        <template v-if="entry.source_reference"> · {{ source($t) }}</template>
    </p>
</template>
