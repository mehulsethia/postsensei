<script setup lang="ts">
import { Head, useHttp } from '@inertiajs/vue3';
import {
    IconDownload,
    IconEdit,
    IconLayoutCards,
    IconPlus,
    IconScissors,
    IconSend,
} from '@tabler/icons-vue';
import { computed, ref } from 'vue';

import CarouselPreview from '@/components/create/carousels/CarouselPreview.vue';
import CarouselSlideEditor from '@/components/create/carousels/CarouselSlideEditor.vue';
import CarouselTemplateDialog from '@/components/create/carousels/CarouselTemplateDialog.vue';
import CreateHeader from '@/components/create/CreateHeader.vue';
import CreateTabs from '@/components/create/CreateTabs.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { openPostComposer } from '@/composables/useGlobalPostComposer';
import AppLayout from '@/layouts/AppLayout.vue';
import { httpErrorMessage } from '@/lib/brandBrain';
import {
    defaultDesign,
    designOf,
    newSlide,
    slidePayload,
    splitIntoSlides,
} from '@/lib/carousel';
import { blank, filled } from '@/lib/helpers';
import { render } from '@/routes/app/create/carousels';
import type {
    CarouselDesign,
    CarouselFormat,
    CarouselSlide,
    CarouselsPageProps,
    CarouselTemplate,
} from '@/types/carousel';
import type { MediaItem } from '@/types/media';

/**
 * Create > Carousels (Personal Brand OS Phase 6). Paste a post or any
 * text, split it into slides, pick a template and open the rendered PDF
 * or images in the composer. Claude does the same through MCP
 * (create-carousel-tool). English only (DECISIONS.md 017).
 */
const props = defineProps<CarouselsPageProps>();

const DEFAULT_TEMPLATE = '';

/** The newest template, else the default design. */
const initialTemplateId = (): string => {
    if (blank(props.templates)) {
        return DEFAULT_TEMPLATE;
    }

    return props.templates[0].id;
};

const selectedTemplateId = ref<string>(initialTemplateId());
const sourceText = ref('');
const slides = ref<CarouselSlide[]>([]);
const format = ref<CarouselFormat>('pdf');
const rendered = ref<MediaItem[]>([]);
const error = ref<string | null>(null);
const templateDialogOpen = ref(false);
const editingTemplate = ref<CarouselTemplate | null>(null);

const http = useHttp({
    carousel_template_id: null as string | null,
    format: 'pdf' as CarouselFormat,
    slides: [] as { heading: string; body: string }[],
});

const selectedTemplate = computed((): CarouselTemplate | null => {
    const template = props.templates.find(
        (candidate) => candidate.id === selectedTemplateId.value,
    );

    if (template === undefined) {
        return null;
    }

    return template;
});

const design = computed((): CarouselDesign => {
    if (selectedTemplate.value === null) {
        return defaultDesign(props.defaultTheme);
    }

    return designOf(selectedTemplate.value);
});

const hasTemplates = computed((): boolean => filled(props.templates));
const hasSourceText = computed((): boolean => filled(sourceText.value));
const hasRendered = computed((): boolean => filled(rendered.value));
const atSlideLimit = computed(
    (): boolean => slides.value.length >= props.limits.maxSlides,
);

const slideCountLabel = computed((): string => {
    return `${slides.value.length} of ${props.limits.maxSlides} slides`;
});

const renderBlocker = computed((): string | null => {
    if (slides.value.length < props.limits.minSlides) {
        return `Add at least ${props.limits.minSlides} slides.`;
    }

    if (slides.value.some((slide) => blank(slide.heading))) {
        return 'Give every slide a heading.';
    }

    return null;
});

const canRender = computed((): boolean => renderBlocker.value === null);

/** The template id the server takes: null for the default design. */
const chosenTemplateId = (): string | null => {
    if (selectedTemplate.value === null) {
        return null;
    }

    return selectedTemplate.value.id;
};

const downloadLabel = (item: MediaItem): string => {
    if (filled(item.original_filename)) {
        return String(item.original_filename);
    }

    return 'Download';
};

const split = (): void => {
    slides.value = splitIntoSlides(
        sourceText.value,
        props.limits.maxSlides,
        props.limits.headingMax,
    );
    rendered.value = [];
};

const addSlide = (): void => {
    slides.value = [...slides.value, newSlide()];
};

const setHeading = (index: number, value: string): void => {
    slides.value[index].heading = value;
};

const setBody = (index: number, value: string): void => {
    slides.value[index].body = value;
};

const swap = (from: number, to: number): void => {
    const next = [...slides.value];

    [next[from], next[to]] = [next[to], next[from]];
    slides.value = next;
};

const moveUp = (index: number): void => {
    swap(index, index - 1);
};

const moveDown = (index: number): void => {
    swap(index, index + 1);
};

const removeSlide = (index: number): void => {
    slides.value = slides.value.filter((_, position) => position !== index);
};

const openNewTemplate = (): void => {
    editingTemplate.value = null;
    templateDialogOpen.value = true;
};

const openEditTemplate = (): void => {
    editingTemplate.value = selectedTemplate.value;
    templateDialogOpen.value = true;
};

const createCarousel = async (): Promise<MediaItem[] | null> => {
    error.value = null;
    http.carousel_template_id = chosenTemplateId();
    http.format = format.value;
    http.slides = slidePayload(slides.value);

    try {
        const response = (await http.post(render.url())) as {
            media: MediaItem[];
        };

        rendered.value = response.media;

        return response.media;
    } catch (failure) {
        error.value = httpErrorMessage(
            failure,
            "Couldn't create the carousel. Try again.",
        );

        return null;
    }
};

/** Renders, then opens the composer with the files and the pasted text. */
const openInComposer = async (): Promise<void> => {
    const media = await createCarousel();

    if (media === null) {
        return;
    }

    openPostComposer({
        draft: {
            content: sourceText.value,
            media,
            scheduled_at: null,
            label_ids: [],
        },
    });
};
</script>

<template>
    <Head title="Carousels" />

    <AppLayout full-width>
        <template #header>
            <CreateHeader />
        </template>

        <div
            class="flex min-h-0 flex-1 flex-col overflow-hidden"
            data-testid="carousels-page"
        >
            <CreateTabs active="carousels" />

            <div
                class="grid min-h-0 flex-1 [scrollbar-gutter:stable] gap-6 overflow-auto px-4 pt-6 pb-12 md:px-8 lg:grid-cols-[minmax(0,1fr)_420px]"
            >
                <div class="min-w-0 space-y-6">
                    <section class="space-y-3 rounded-xl border p-4">
                        <div
                            class="flex flex-wrap items-end justify-between gap-3"
                        >
                            <div class="min-w-56 flex-1 space-y-2">
                                <Label for="carousel-template">Template</Label>
                                <NativeSelect
                                    id="carousel-template"
                                    v-model="selectedTemplateId"
                                    data-testid="carousel-template-select"
                                >
                                    <NativeSelectOption
                                        :value="DEFAULT_TEMPLATE"
                                    >
                                        Default design
                                    </NativeSelectOption>
                                    <NativeSelectOption
                                        v-for="template in templates"
                                        :key="template.id"
                                        :value="template.id"
                                    >
                                        {{ template.name }}
                                    </NativeSelectOption>
                                </NativeSelect>
                            </div>
                            <div class="flex gap-2">
                                <Button
                                    v-if="selectedTemplate"
                                    variant="outline"
                                    data-testid="carousel-template-edit"
                                    @click="openEditTemplate"
                                >
                                    <IconEdit class="size-4" />
                                    Edit
                                </Button>
                                <Button
                                    variant="outline"
                                    data-testid="carousel-template-new"
                                    @click="openNewTemplate"
                                >
                                    <IconPlus class="size-4" />
                                    New template
                                </Button>
                            </div>
                        </div>
                        <p
                            v-if="!hasTemplates"
                            class="text-sm text-muted-foreground"
                        >
                            Save your colors, type and name once as a template,
                            and every carousel looks like you.
                        </p>
                    </section>

                    <section class="space-y-3 rounded-xl border p-4">
                        <Label for="carousel-source">Your text</Label>
                        <Textarea
                            id="carousel-source"
                            v-model="sourceText"
                            rows="6"
                            placeholder="Paste a LinkedIn, X or Threads post, notes or an article. Each paragraph becomes a slide; a short first line becomes its heading."
                            data-testid="carousel-source"
                        />
                        <Button
                            variant="outline"
                            :disabled="!hasSourceText"
                            data-testid="carousel-split"
                            @click="split"
                        >
                            <IconScissors class="size-4" />
                            Split into slides
                        </Button>
                    </section>

                    <section class="space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="font-heading text-base font-medium">
                                Slides
                            </h2>
                            <span
                                class="text-sm text-muted-foreground"
                                data-testid="carousel-slide-count"
                                >{{ slideCountLabel }}</span
                            >
                        </div>

                        <CarouselSlideEditor
                            v-for="(slide, index) in slides"
                            :key="slide.key"
                            :slide="slide"
                            :index="index"
                            :total="slides.length"
                            @heading="setHeading(index, $event)"
                            @body="setBody(index, $event)"
                            @move-up="moveUp(index)"
                            @move-down="moveDown(index)"
                            @remove="removeSlide(index)"
                        />

                        <Button
                            variant="outline"
                            :disabled="atSlideLimit"
                            data-testid="carousel-add-slide"
                            @click="addSlide"
                        >
                            <IconPlus class="size-4" />
                            Add slide
                        </Button>
                    </section>

                    <section class="space-y-3 rounded-xl border p-4">
                        <div class="space-y-2">
                            <Label for="carousel-format">Create as</Label>
                            <NativeSelect
                                id="carousel-format"
                                v-model="format"
                                data-testid="carousel-format"
                            >
                                <NativeSelectOption
                                    v-for="option in options.formats"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </NativeSelectOption>
                            </NativeSelect>
                        </div>
                        <p
                            v-if="renderBlocker"
                            class="text-sm text-muted-foreground"
                            data-testid="carousel-render-blocker"
                        >
                            {{ renderBlocker }}
                        </p>
                        <p
                            v-if="error"
                            class="text-sm text-destructive"
                            data-testid="carousel-error"
                        >
                            {{ error }}
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <Button
                                :disabled="!canRender"
                                :loading="http.processing"
                                data-testid="carousel-open-composer"
                                @click="openInComposer"
                            >
                                <IconSend class="size-4" />
                                Create & open in composer
                            </Button>
                        </div>
                        <ul
                            v-if="hasRendered"
                            class="space-y-1 text-sm"
                            data-testid="carousel-downloads"
                        >
                            <li v-for="item in rendered" :key="item.id">
                                <a
                                    :href="item.url"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 underline underline-offset-4"
                                >
                                    <IconDownload class="size-4" />
                                    {{ downloadLabel(item) }}
                                </a>
                            </li>
                        </ul>
                    </section>
                </div>

                <aside
                    class="min-w-0 space-y-3 lg:sticky lg:top-0 lg:self-start"
                >
                    <div class="flex items-center gap-2 text-sm font-medium">
                        <IconLayoutCards class="size-4" />
                        Preview
                    </div>
                    <CarouselPreview :design="design" :slides="slides" />
                </aside>
            </div>
        </div>

        <CarouselTemplateDialog
            v-model:open="templateDialogOpen"
            :template="editingTemplate"
            :default-theme="defaultTheme"
            :options="options"
        />
    </AppLayout>
</template>
