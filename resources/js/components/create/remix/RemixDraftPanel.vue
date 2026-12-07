<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import {
    IconAlertTriangle,
    IconBulb,
    IconSend,
    IconSparkles,
} from '@tabler/icons-vue';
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
    httpErrorMessage,
    newRequestKey,
    type Translate,
} from '@/lib/brandBrain';
import { filled } from '@/lib/helpers';
import { angles as anglesRoute, drafts } from '@/routes/app/create/remix';
import type {
    AngleSuggestion,
    Generation,
    ReadSourceResponse,
    RemixAngle,
    RemixBrand,
    RemixMode,
    RemixOptions,
} from '@/types/remix';

/**
 * Turns the source post into the brand's own draft: the same idea in its voice, the user's
 * own take, or an angle (the AI suggests some, with why the source works). The draft is
 * reviewed here, then opens in the composer with any media the user ticked.
 */
const props = defineProps<{
    read: ReadSourceResponse;
    selectedMediaIds: string[];
    brands: RemixBrand[];
    options: RemixOptions;
    canGenerate: boolean;
}>();

const brandId = ref(props.brands[0]?.id ?? '');

const http = useHttp({
    request_key: '',
    mode: 'replicate' as RemixMode,
    take: '',
    angle: '',
    framework: '' as string,
    objective: 'educate',
    platform: 'linkedin',
    length: 'medium',
    instructions: '',
    source: props.read.source,
});

const anglesHttp = useHttp({
    request_key: '',
    platform: 'linkedin',
    source: props.read.source,
});

const suggestion = ref<AngleSuggestion | null>(null);
const pickedAngle = ref<string | null>(null);
const generation = ref<Generation | null>(null);
const draft = ref('');
const error = ref<string | null>(null);

const isOwnTake = computed((): boolean => http.mode === 'own_take');
const isAngle = computed((): boolean => http.mode === 'angle');
const hasDraft = computed((): boolean => filled(draft.value));
const hasSuggestion = computed((): boolean => suggestion.value !== null);

const suggestedAngles = computed((): RemixAngle[] => {
    if (suggestion.value === null) {
        return [];
    }

    return suggestion.value.output.angles;
});

const whyItWorks = computed((): string => {
    if (suggestion.value === null) {
        return '';
    }

    return suggestion.value.output.why_it_works;
});

const selectedFramework = computed(() =>
    props.options.frameworks.find(
        (framework) => framework.value === http.framework,
    ),
);

const frameworkHint = ($t: Translate): string => {
    const framework = selectedFramework.value;

    if (framework === undefined) {
        return $t('remix.draft.no_framework_hint');
    }

    return `${framework.steps.join(' → ')}. ${framework.best_for}`;
};

const selectedMedia = computed(() =>
    props.read.media.filter((item) => props.selectedMediaIds.includes(item.id)),
);

const generateDisabled = computed((): boolean => {
    if (!props.canGenerate) {
        return true;
    }

    return !filled(brandId.value);
});

const generateLabel = computed((): string => {
    if (generation.value === null) {
        return 'remix.draft.submit';
    }

    return 'remix.draft.submit_another';
});

const openLabel = ($t: Translate): string => {
    if (filled(selectedMedia.value)) {
        return $t('remix.draft.open_with_media', {
            count: String(selectedMedia.value.length),
        });
    }

    return $t('brand_brain.generate.open_composer');
};

const modeClass = (mode: RemixMode): string => {
    if (http.mode === mode) {
        return 'border-primary-text bg-primary/10';
    }

    return 'hover:bg-muted';
};

const angleClass = (angle: RemixAngle): string => {
    if (pickedAngle.value === angle.title) {
        return 'border-primary-text bg-primary/10';
    }

    return 'hover:bg-muted';
};

const angleFramework = (angle: RemixAngle): string => {
    const framework = props.options.frameworks.find(
        (option) => option.value === angle.framework,
    );

    if (framework === undefined) {
        return '';
    }

    return framework.label;
};

const chooseMode = (mode: RemixMode): void => {
    http.mode = mode;
};

const suggestAngles = async (): Promise<void> => {
    error.value = null;
    anglesHttp.request_key = newRequestKey();
    anglesHttp.platform = http.platform;

    try {
        const response = (await anglesHttp.post(
            anglesRoute.url(brandId.value),
        )) as { suggestion: AngleSuggestion };

        suggestion.value = response.suggestion;
        http.mode = 'angle';
    } catch (failure) {
        error.value = httpErrorMessage(
            failure,
            trans('remix.draft.angles_failed'),
        );
    }
};

const pickAngle = (angle: RemixAngle): void => {
    pickedAngle.value = angle.title;
    http.mode = 'angle';
    http.angle = `${angle.title}: ${angle.angle} Opening line: ${angle.hook}`;

    if (angle.framework !== null) {
        http.framework = angle.framework;
    }
};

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
        const response = (await http.post(drafts.url(brandId.value))) as {
            generation: Generation;
        };

        generation.value = response.generation;
        draft.value = draftText(response.generation);
    } catch (failure) {
        error.value = httpErrorMessage(failure, trans('remix.draft.failed'));
    }
};

const updateDraft = (value: string | number): void => {
    draft.value = String(value);
};

const openInComposer = (): void => {
    openPostComposer({
        draft: {
            content: draft.value,
            media: selectedMedia.value,
            scheduled_at: null,
            label_ids: [],
        },
    });
};
</script>

<template>
    <div class="grid gap-6 lg:grid-cols-2" data-testid="remix-draft-panel">
        <form
            class="space-y-5 rounded-lg border bg-card p-5"
            @submit.prevent="generate"
        >
            <div class="space-y-2">
                <Label>{{ $t('remix.draft.how') }}</Label>
                <div class="grid gap-2 sm:grid-cols-3">
                    <button
                        v-for="mode in options.modes"
                        :key="mode.value"
                        type="button"
                        class="rounded-md border p-3 text-left transition-control"
                        :class="modeClass(mode.value)"
                        :data-testid="`remix-mode-${mode.value}`"
                        @click="chooseMode(mode.value)"
                    >
                        <span class="block text-sm font-medium">{{
                            mode.label
                        }}</span>
                        <span class="block text-xs text-muted-foreground">{{
                            mode.description
                        }}</span>
                    </button>
                </div>
            </div>

            <div v-if="isOwnTake" class="space-y-2">
                <Label for="remix-take">{{ $t('remix.draft.take') }}</Label>
                <Textarea
                    id="remix-take"
                    v-model="http.take"
                    rows="4"
                    :placeholder="$t('remix.draft.take_placeholder')"
                    data-testid="remix-take"
                />
                <p
                    v-if="http.errors.take"
                    class="text-sm text-destructive-text"
                >
                    {{ http.errors.take }}
                </p>
            </div>

            <div v-if="isAngle" class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <Label for="remix-angle">{{
                        $t('remix.draft.angle')
                    }}</Label>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :loading="anglesHttp.processing"
                        :disabled="generateDisabled"
                        data-testid="remix-suggest-angles"
                        @click="suggestAngles"
                    >
                        <IconBulb class="size-4" />
                        {{ $t('remix.draft.suggest_angles') }}
                    </Button>
                </div>

                <div
                    v-if="hasSuggestion"
                    class="space-y-2"
                    data-testid="remix-angles"
                >
                    <p
                        class="rounded-md bg-muted p-3 text-sm"
                        data-testid="remix-why-it-works"
                    >
                        <span class="font-medium"
                            >{{ $t('remix.draft.why_it_works') }}
                        </span>
                        {{ whyItWorks }}
                    </p>
                    <button
                        v-for="(angle, index) in suggestedAngles"
                        :key="angle.title"
                        type="button"
                        class="block w-full rounded-md border p-3 text-left transition-control"
                        :class="angleClass(angle)"
                        :data-testid="`remix-angle-${index}`"
                        @click="pickAngle(angle)"
                    >
                        <span class="block text-sm font-medium">{{
                            angle.title
                        }}</span>
                        <span class="block text-sm text-muted-foreground">{{
                            angle.angle
                        }}</span>
                        <span class="mt-1 block text-xs text-primary-text">{{
                            angleFramework(angle)
                        }}</span>
                    </button>
                </div>

                <Textarea
                    id="remix-angle"
                    v-model="http.angle"
                    rows="3"
                    :placeholder="$t('remix.draft.angle_placeholder')"
                    data-testid="remix-angle"
                />
                <p
                    v-if="http.errors.angle"
                    class="text-sm text-destructive-text"
                >
                    {{ http.errors.angle }}
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-2">
                    <Label for="remix-brand">{{
                        $t('remix.draft.brand')
                    }}</Label>
                    <NativeSelect
                        id="remix-brand"
                        v-model="brandId"
                        class="w-full"
                        data-testid="remix-brand"
                    >
                        <NativeSelectOption
                            v-for="brand in brands"
                            :key="brand.id"
                            :value="brand.id"
                        >
                            {{ brand.name }}
                        </NativeSelectOption>
                    </NativeSelect>
                </div>
                <div class="space-y-2">
                    <Label for="remix-platform">{{
                        $t('brand_brain.generate.network')
                    }}</Label>
                    <NativeSelect
                        id="remix-platform"
                        v-model="http.platform"
                        class="w-full"
                        data-testid="remix-platform"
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
                    <Label for="remix-objective">{{
                        $t('brand_brain.generate.goal')
                    }}</Label>
                    <NativeSelect
                        id="remix-objective"
                        v-model="http.objective"
                        class="w-full"
                        data-testid="remix-objective"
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
                    <Label for="remix-length">{{
                        $t('brand_brain.generate.length')
                    }}</Label>
                    <NativeSelect
                        id="remix-length"
                        v-model="http.length"
                        class="w-full"
                        data-testid="remix-length"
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
                    <Label for="remix-framework">{{
                        $t('brand_brain.generate.framework')
                    }}</Label>
                    <NativeSelect
                        id="remix-framework"
                        v-model="http.framework"
                        class="w-full"
                        data-testid="remix-framework"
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
                    <p class="text-sm text-muted-foreground">
                        {{ frameworkHint($t) }}
                    </p>
                </div>
            </div>

            <div class="space-y-2">
                <Label for="remix-instructions">{{
                    $t('brand_brain.generate.instructions')
                }}</Label>
                <Textarea
                    id="remix-instructions"
                    v-model="http.instructions"
                    rows="2"
                    :placeholder="
                        $t('brand_brain.generate.instructions_placeholder')
                    "
                    data-testid="remix-instructions"
                />
            </div>

            <p
                v-if="error"
                class="flex items-start gap-2 text-sm text-destructive-text"
                data-testid="remix-error"
            >
                <IconAlertTriangle class="mt-0.5 size-4 shrink-0" />
                {{ error }}
            </p>

            <Button
                type="submit"
                :loading="http.processing"
                :disabled="generateDisabled"
                data-testid="remix-generate"
            >
                <IconSparkles class="size-4" />
                {{ $t(generateLabel) }}
            </Button>
        </form>

        <section
            class="space-y-4 rounded-lg border bg-card p-5"
            data-testid="remix-result"
        >
            <template v-if="generation">
                <div class="space-y-2">
                    <Label for="remix-draft">{{
                        $t('brand_brain.generate.review')
                    }}</Label>
                    <Textarea
                        id="remix-draft"
                        :model-value="draft"
                        rows="12"
                        data-testid="remix-draft"
                        @update:model-value="updateDraft"
                    />
                </div>
                <Button
                    :disabled="!hasDraft"
                    data-testid="remix-open-composer"
                    @click="openInComposer"
                >
                    <IconSend class="size-4" />
                    {{ openLabel($t) }}
                </Button>
                <BrandGenerationDetails :generation="generation" />
            </template>
            <div
                v-else
                class="flex h-full min-h-48 flex-col items-center justify-center text-center"
            >
                <IconSparkles class="mb-2 size-6 text-muted-foreground" />
                <p class="text-sm text-muted-foreground">
                    {{ $t('remix.draft.placeholder') }}
                </p>
            </div>
        </section>
    </div>
</template>
