<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { useDebounceFn, useElementSize } from '@vueuse/core';
import { trans } from 'laravel-vue-i18n';
import { computed, ref, useTemplateRef, watch } from 'vue';

import { httpErrorMessage } from '@/lib/brandBrain';
import {
    PREVIEW_GUTTER,
    SLIDE_WIDTH,
    slideHeight,
    slidePayload,
} from '@/lib/carousel';
import { blank, filled } from '@/lib/helpers';
import { preview } from '@/routes/app/create/carousels';
import type { CarouselDesign, CarouselSlide } from '@/types/carousel';

/**
 * The slides as they will render: the server's HTML for the same document
 * Chrome prints, in an iframe that may run nothing and load nothing.
 */
const props = defineProps<{
    design: CarouselDesign;
    slides: CarouselSlide[];
}>();

const html = ref('');
const error = ref<string | null>(null);
const container = useTemplateRef<HTMLElement>('container');
const { width } = useElementSize(container);

const http = useHttp({
    layout: props.design.layout,
    size: props.design.size,
    theme: props.design.theme,
    slides: slidePayload(props.slides),
});

const hasSlides = computed((): boolean => !blank(props.slides));
const frameWidth = SLIDE_WIDTH + PREVIEW_GUTTER * 2;

const frameHeight = computed((): number => {
    const height = slideHeight(props.design) + PREVIEW_GUTTER;

    return props.slides.length * height + PREVIEW_GUTTER;
});

const scale = computed((): number => {
    if (width.value === 0) {
        return 0.3;
    }

    return width.value / frameWidth;
});

const wrapperStyle = computed(() => ({
    height: `${frameHeight.value * scale.value}px`,
}));

const frameStyle = computed(() => ({
    width: `${frameWidth}px`,
    height: `${frameHeight.value}px`,
    transform: `scale(${scale.value})`,
}));

const refresh = async (): Promise<void> => {
    if (!hasSlides.value) {
        html.value = '';

        return;
    }

    http.layout = props.design.layout;
    http.size = props.design.size;
    http.theme = props.design.theme;
    http.slides = slidePayload(props.slides);

    try {
        const response = (await http.post(preview.url())) as
            | { html: string }
            | undefined;

        if (response === undefined) {
            error.value = firstError(http.errors);

            return;
        }

        html.value = response.html;
        error.value = null;
    } catch (failure) {
        error.value = httpErrorMessage(
            failure,
            trans('carousels.preview.failed'),
        );
    }
};

/** The first message of a refused preview (a photo that expired, a slide too long). */
const firstError = (errors: Record<string, string | undefined>): string => {
    const message = Object.values(errors).find((value) => filled(value));

    if (message === undefined) {
        return trans('carousels.preview.failed');
    }

    return message;
};

const scheduleRefresh = useDebounceFn(refresh, 300);

watch(() => [props.design, props.slides], scheduleRefresh, {
    deep: true,
    immediate: true,
});
</script>

<template>
    <div class="w-full" data-testid="carousel-preview">
        <!-- Measured instead of the preview itself: its height never depends on the scale. -->
        <div ref="container" class="h-0 w-full" aria-hidden="true" />
        <p
            v-if="!hasSlides"
            class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            {{ $t('carousels.preview.empty') }}
        </p>
        <template v-else>
            <p
                v-if="error"
                class="mb-3 text-sm text-destructive"
                data-testid="carousel-preview-error"
            >
                {{ error }}
            </p>
            <div class="overflow-hidden rounded-xl" :style="wrapperStyle">
                <iframe
                    :title="$t('carousels.preview.title')"
                    sandbox=""
                    class="origin-top-left border-0"
                    :style="frameStyle"
                    :srcdoc="html"
                    data-testid="carousel-preview-frame"
                />
            </div>
        </template>
    </div>
</template>
