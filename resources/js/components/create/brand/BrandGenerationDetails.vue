<script setup lang="ts">
import { IconInfoCircle } from '@tabler/icons-vue';
import { computed } from 'vue';

import { Badge } from '@/components/ui/badge';
import {
    formatMicros,
    isSyntheticPrice,
    shortHash,
    type Translate,
} from '@/lib/brandBrain';
import { filled } from '@/lib/helpers';
import type { ContextReference, Generation } from '@/types/brand-brain';

/** Where a draft came from: the entry versions it used, its prompt version and its usage. */
const props = defineProps<{
    generation: Generation;
}>();

const hashtags = computed((): string[] => {
    if (props.generation.output === null) {
        return [];
    }

    return props.generation.output.hashtags;
});

const missingContext = computed((): string[] => {
    if (props.generation.output === null) {
        return [];
    }

    if (!props.generation.output.needs_more_context) {
        return [];
    }

    return props.generation.output.missing_context;
});

const usedIds = computed((): Set<string> => {
    if (props.generation.output === null) {
        return new Set();
    }

    return new Set(props.generation.output.used_entry_ids);
});

const hasWarnings = computed((): boolean =>
    filled(props.generation.context_warnings),
);
const hasMissingContext = computed((): boolean => filled(missingContext.value));
const hasHashtags = computed((): boolean => filled(hashtags.value));

const promptLine = ($t: Translate): string => {
    const prompt = $t('brand_brain.details.prompt', {
        hash: shortHash(props.generation.prompt_hash),
    });

    return `${props.generation.task} v${props.generation.task_version} · ${prompt} · ${props.generation.provider} / ${props.generation.model}`;
};

const usageLine = ($t: Translate): string => {
    const { usage, attempts } = props.generation;

    return $t('brand_brain.details.usage', {
        input: String(usage.input_tokens ?? 0),
        output: String(usage.output_tokens ?? 0),
        attempts: String(attempts),
        estimated: formatMicros(usage.estimated_cost_micros, $t),
        reported: formatMicros(usage.actual_cost_micros, $t),
    });
};

const showsPriceNote = computed((): boolean => {
    return isSyntheticPrice(props.generation);
});

const referenceLabel = (reference: ContextReference): string =>
    `${reference.title} (v${reference.version})`;

const referenceVariant = (
    reference: ContextReference,
): 'default' | 'secondary' => {
    if (usedIds.value.has(reference.entry_version_id)) {
        return 'default';
    }

    return 'secondary';
};
</script>

<template>
    <div class="space-y-4 text-sm" data-testid="brand-generation-details">
        <div v-if="hasHashtags" class="flex flex-wrap gap-1">
            <Badge v-for="tag in hashtags" :key="tag" variant="secondary">{{
                tag
            }}</Badge>
        </div>

        <div
            v-if="hasMissingContext"
            class="rounded-md bg-info-subtle p-3 text-info-text"
            data-testid="brand-generation-needs-context"
        >
            <p class="font-medium">
                {{ $t('brand_brain.details.needs_context') }}
            </p>
            <ul class="mt-1 list-disc pl-5">
                <li v-for="item in missingContext" :key="item">{{ item }}</li>
            </ul>
        </div>

        <ul
            v-if="hasWarnings"
            class="space-y-1 text-muted-foreground"
            data-testid="brand-generation-warnings"
        >
            <li
                v-for="warning in generation.context_warnings"
                :key="warning"
                class="flex gap-2"
            >
                <IconInfoCircle class="mt-0.5 size-4 shrink-0" />
                {{ warning }}
            </li>
        </ul>

        <div>
            <p class="mb-2 font-medium">
                {{ $t('brand_brain.details.entries') }}
            </p>
            <p class="mb-2 text-xs text-muted-foreground">
                {{ $t('brand_brain.details.entries_help') }}
            </p>
            <div
                class="flex flex-wrap gap-1"
                data-testid="brand-generation-context"
            >
                <Badge
                    v-for="reference in generation.context"
                    :key="reference.entry_version_id"
                    :variant="referenceVariant(reference)"
                >
                    {{ referenceLabel(reference) }}
                </Badge>
            </div>
        </div>

        <div
            class="space-y-1 text-xs text-muted-foreground"
            data-testid="brand-generation-meta"
        >
            <p>{{ promptLine($t) }}</p>
            <p>{{ usageLine($t) }}</p>
            <p v-if="showsPriceNote">
                {{ $t('brand_brain.details.synthetic_price') }}
            </p>
        </div>
    </div>
</template>
