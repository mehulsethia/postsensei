<script setup lang="ts">
import { router, useHttp } from '@inertiajs/vue3';
import { IconAlertTriangle, IconSend, IconSparkles } from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import BrandGenerationDetails from '@/components/create/brand/BrandGenerationDetails.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { openPostComposer } from '@/composables/useGlobalPostComposer';
import {
    activePillars,
    httpErrorMessage,
    newRequestKey,
    type Translate,
} from '@/lib/brandBrain';
import { filled } from '@/lib/helpers';
import { store } from '@/routes/app/create/brand/drafts';
import type {
    BrandBrainOptions,
    BrandDetail,
    Generation,
} from '@/types/brand-brain';

/**
 * Generate one draft from the Brand Brain, review and edit it here, then open it
 * in the composer. Nothing is saved or published from this panel: the composer
 * saves the draft, and the workspace's approval rules apply there.
 */
const props = defineProps<{
    brand: BrandDetail;
    options: BrandBrainOptions;
    canGenerate: boolean;
}>();

const http = useHttp({
    request_key: '',
    objective: 'educate',
    pillar_entry_id: '' as string,
    topic: '',
    instructions: '',
    platform: 'linkedin',
    length: 'medium',
    framework: '' as string,
});

const generation = ref<Generation | null>(null);
const draft = ref('');
const error = ref<string | null>(null);

const pillars = computed(() => activePillars(props.brand.entries));
const hasDraft = computed((): boolean => filled(draft.value));
const brandArchived = computed(
    (): boolean => props.brand.status === 'archived',
);

const generateDisabled = computed((): boolean => {
    if (!props.canGenerate) {
        return true;
    }

    return brandArchived.value;
});

const selectedFramework = computed(() =>
    props.options.frameworks.find(
        (framework) => framework.value === http.framework,
    ),
);

const frameworkHint = ($t: Translate): string => {
    const framework = selectedFramework.value;

    if (framework === undefined) {
        return $t('brand_brain.generate.no_framework_hint');
    }

    return `${framework.steps.join(' → ')}. ${framework.best_for}`;
};

const generateLabel = computed((): string => {
    if (generation.value === null) {
        return 'brand_brain.generate.submit';
    }

    return 'brand_brain.generate.submit_another';
});

const draftText = (result: Generation): string => {
    if (result.output === null) {
        return '';
    }

    return result.output.content;
};

const generate = async (): Promise<void> => {
    error.value = null;
    http.request_key = newRequestKey();

    try {
        // An empty pillar is sent as '' and reaches the controller as null
        // (Laravel's ConvertEmptyStringsToNull).
        const response = (await http.post(store.url(props.brand.id))) as {
            generation: Generation;
        };

        generation.value = response.generation;
        draft.value = draftText(response.generation);
        router.reload({ only: ['generations', 'usage'] });
    } catch (failure) {
        error.value = httpErrorMessage(
            failure,
            trans('brand_brain.generate.failed'),
        );
    }
};

const updateDraft = (value: string | number): void => {
    draft.value = String(value);
};

/** Opens the existing composer with the reviewed text; saving happens there. */
const openInComposer = (): void => {
    openPostComposer({
        draft: {
            content: draft.value,
            media: [],
            scheduled_at: null,
            label_ids: [],
        },
    });
};
</script>

<template>
    <div class="grid gap-6 lg:grid-cols-2" data-testid="brand-generate-panel">
        <form
            class="space-y-4 rounded-lg border bg-card p-5"
            @submit.prevent="generate"
        >
            <div>
                <h3 class="font-medium">
                    {{ $t('brand_brain.generate.title') }}
                </h3>
                <p class="text-sm text-muted-foreground">
                    {{
                        $t('brand_brain.generate.description', {
                            brand: brand.name,
                        })
                    }}
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-2">
                    <Label for="brand-generate-objective">{{
                        $t('brand_brain.generate.goal')
                    }}</Label>
                    <NativeSelect
                        id="brand-generate-objective"
                        v-model="http.objective"
                        class="w-full"
                        data-testid="brand-generate-objective"
                    >
                        <NativeSelectOption
                            v-for="objective in options.objectives"
                            :key="objective.value"
                            :value="objective.value"
                        >
                            {{ objective.label }}
                        </NativeSelectOption>
                    </NativeSelect>
                </div>
                <div class="space-y-2">
                    <Label for="brand-generate-pillar">{{
                        $t('brand_brain.generate.pillar')
                    }}</Label>
                    <NativeSelect
                        id="brand-generate-pillar"
                        v-model="http.pillar_entry_id"
                        class="w-full"
                        data-testid="brand-generate-pillar"
                    >
                        <NativeSelectOption value="">{{
                            $t('brand_brain.generate.no_pillar')
                        }}</NativeSelectOption>
                        <NativeSelectOption
                            v-for="pillar in pillars"
                            :key="pillar.entry_id"
                            :value="pillar.entry_id"
                        >
                            {{ pillar.title }}
                        </NativeSelectOption>
                    </NativeSelect>
                </div>
                <div class="space-y-2">
                    <Label for="brand-generate-platform">{{
                        $t('brand_brain.generate.network')
                    }}</Label>
                    <NativeSelect
                        id="brand-generate-platform"
                        v-model="http.platform"
                        class="w-full"
                        data-testid="brand-generate-platform"
                    >
                        <NativeSelectOption
                            v-for="platform in options.platforms"
                            :key="platform.value"
                            :value="platform.value"
                        >
                            {{ platform.label }}
                        </NativeSelectOption>
                    </NativeSelect>
                </div>
                <div class="space-y-2">
                    <Label for="brand-generate-length">{{
                        $t('brand_brain.generate.length')
                    }}</Label>
                    <NativeSelect
                        id="brand-generate-length"
                        v-model="http.length"
                        class="w-full"
                        data-testid="brand-generate-length"
                    >
                        <NativeSelectOption
                            v-for="length in options.lengths"
                            :key="length.value"
                            :value="length.value"
                        >
                            {{ length.label }}
                        </NativeSelectOption>
                    </NativeSelect>
                </div>
                <div class="space-y-2 sm:col-span-2">
                    <Label for="brand-generate-framework">{{
                        $t('brand_brain.generate.framework')
                    }}</Label>
                    <NativeSelect
                        id="brand-generate-framework"
                        v-model="http.framework"
                        class="w-full"
                        data-testid="brand-generate-framework"
                    >
                        <NativeSelectOption value="">{{
                            $t('brand_brain.generate.no_framework')
                        }}</NativeSelectOption>
                        <NativeSelectOption
                            v-for="framework in options.frameworks"
                            :key="framework.value"
                            :value="framework.value"
                        >
                            {{ framework.label }}
                        </NativeSelectOption>
                    </NativeSelect>
                    <p
                        class="text-sm text-muted-foreground"
                        data-testid="brand-generate-framework-hint"
                    >
                        {{ frameworkHint($t) }}
                    </p>
                </div>
            </div>

            <div class="space-y-2">
                <Label for="brand-generate-topic">{{
                    $t('brand_brain.generate.topic')
                }}</Label>
                <Textarea
                    id="brand-generate-topic"
                    v-model="http.topic"
                    rows="3"
                    :placeholder="$t('brand_brain.generate.topic_placeholder')"
                    data-testid="brand-generate-topic"
                />
                <p
                    v-if="http.errors.topic"
                    class="text-sm text-destructive-text"
                >
                    {{ http.errors.topic }}
                </p>
            </div>

            <div class="space-y-2">
                <Label for="brand-generate-instructions">{{
                    $t('brand_brain.generate.instructions')
                }}</Label>
                <Textarea
                    id="brand-generate-instructions"
                    v-model="http.instructions"
                    rows="2"
                    :placeholder="
                        $t('brand_brain.generate.instructions_placeholder')
                    "
                    data-testid="brand-generate-instructions"
                />
            </div>

            <p
                v-if="error"
                class="flex items-start gap-2 text-sm text-destructive-text"
                data-testid="brand-generate-error"
            >
                <IconAlertTriangle class="mt-0.5 size-4 shrink-0" />
                {{ error }}
            </p>

            <Button
                type="submit"
                :loading="http.processing"
                :disabled="generateDisabled"
                data-testid="brand-generate-submit"
            >
                <IconSparkles class="size-4" />
                {{ $t(generateLabel) }}
            </Button>
        </form>

        <section
            class="space-y-4 rounded-lg border bg-card p-5"
            data-testid="brand-generate-result"
        >
            <template v-if="generation">
                <div class="space-y-2">
                    <Label for="brand-generate-draft">{{
                        $t('brand_brain.generate.review')
                    }}</Label>
                    <Textarea
                        id="brand-generate-draft"
                        :model-value="draft"
                        rows="12"
                        data-testid="brand-generate-draft"
                        @update:model-value="updateDraft"
                    />
                </div>
                <Button
                    :disabled="!hasDraft"
                    data-testid="brand-generate-open-composer"
                    @click="openInComposer"
                >
                    <IconSend class="size-4" />
                    {{ $t('brand_brain.generate.open_composer') }}
                </Button>
                <BrandGenerationDetails :generation="generation" />
            </template>
            <div
                v-else
                class="flex h-full min-h-48 flex-col items-center justify-center text-center"
            >
                <IconSparkles class="mb-2 size-6 text-muted-foreground" />
                <p class="text-sm text-muted-foreground">
                    {{ $t('brand_brain.generate.placeholder') }}
                </p>
            </div>
        </section>
    </div>
</template>
