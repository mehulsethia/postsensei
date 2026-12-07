<script setup lang="ts">
import { Head, useHttp } from '@inertiajs/vue3';
import {
    IconDownload,
    IconEdit,
    IconFileTypePdf,
    IconFileZip,
    IconLayoutCards,
    IconPlus,
    IconScissors,
    IconSend,
} from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import CarouselPreview from '@/components/create/carousels/CarouselPreview.vue';
import CarouselSlideEditor from '@/components/create/carousels/CarouselSlideEditor.vue';
import CarouselTemplateDialog from '@/components/create/carousels/CarouselTemplateDialog.vue';
import CarouselThreadImport from '@/components/create/carousels/CarouselThreadImport.vue';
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
    importedPhoto,
    newSlide,
    slidePayload,
    splitIntoSlides,
} from '@/lib/carousel';
import { blank, filled } from '@/lib/helpers';
import { download, render } from '@/routes/app/create/carousels';
import type {
    CarouselCredit,
    CarouselDesign,
    CarouselFormat,
    CarouselPhoto,
    CarouselPreset,
    CarouselPresetName,
    CarouselSize,
    CarouselSlide,
    CarouselSlidePayload,
    CarouselsPageProps,
    CarouselTemplate,
    CarouselThreadImportResult,
    ImportedThread,
} from '@/types/carousel';
import type { MediaItem } from '@/types/media';

/**
 * Create > Carousels (PostSensei Phase 6). Import an X or Threads
 * thread, or paste a post or any text and split it into slides, pick a
 * template and open the rendered PDF or images in the composer. Claude does the same through MCP
 * (create-carousel-tool). English only (DECISIONS.md 017).
 */
const props = defineProps<CarouselsPageProps>();

const DEFAULT_TEMPLATE = '';

/** Built-in presets share the template picker; their values carry this prefix. */
const PRESET_PREFIX = 'preset:';

/** The Size picker's value that keeps the design's own size. */
const DESIGN_SIZE = '';

const presetValue = (preset: CarouselPreset): string => {
    return `${PRESET_PREFIX}${preset.value}`;
};

/** The newest template, else the default design. */
const initialTemplateId = (): string => {
    if (blank(props.templates)) {
        return DEFAULT_TEMPLATE;
    }

    return props.templates[0].id;
};

const selectedTemplateId = ref<string>(initialTemplateId());
const selectedSize = ref<CarouselSize | typeof DESIGN_SIZE>(DESIGN_SIZE);
const sourceText = ref('');
const slides = ref<CarouselSlide[]>([]);
const format = ref<CarouselFormat>('pdf');
const rendered = ref<MediaItem[]>([]);
const error = ref<string | null>(null);
const templateDialogOpen = ref(false);
const editingTemplate = ref<CarouselTemplate | null>(null);
const importedThread = ref<ImportedThread | null>(null);
const importNotice = ref<string | null>(null);
const credit = ref<CarouselCredit>('author');

const http = useHttp({
    carousel_template_id: null as string | null,
    preset: null as CarouselPresetName | null,
    size: null as CarouselSize | null,
    format: 'pdf' as CarouselFormat,
    author_name: null as string | null,
    author_handle: null as string | null,
    author_avatar_id: null as string | null,
    author_verified: false,
    slides: [] as CarouselSlidePayload[],
});

/** Which button's request is running: opening the composer or a download. */
type PendingAction = 'composer' | CarouselFormat;

const pendingAction = ref<PendingAction | null>(null);

const isPending = (action: PendingAction): boolean => {
    return pendingAction.value === action;
};

const isBusy = computed((): boolean => pendingAction.value !== null);

const selectedTemplate = computed((): CarouselTemplate | null => {
    const template = props.templates.find(
        (candidate) => candidate.id === selectedTemplateId.value,
    );

    if (template === undefined) {
        return null;
    }

    return template;
});

const selectedPreset = computed((): CarouselPreset | null => {
    const preset = props.presets.find(
        (candidate) => presetValue(candidate) === selectedTemplateId.value,
    );

    if (preset === undefined) {
        return null;
    }

    return preset;
});

/** The size picked on the page, or null to keep the design's own. */
const chosenSize = (): CarouselSize | null => {
    if (selectedSize.value === DESIGN_SIZE) {
        return null;
    }

    return selectedSize.value;
};

const pickedDesign = computed((): CarouselDesign => {
    if (selectedTemplate.value !== null) {
        return designOf(selectedTemplate.value);
    }

    if (selectedPreset.value !== null) {
        return {
            ...selectedPreset.value.design,
            theme: { ...selectedPreset.value.design.theme },
        };
    }

    return defaultDesign(props.defaultTheme);
});

const templateDesign = computed((): CarouselDesign => {
    const size = chosenSize();

    if (size === null) {
        return pickedDesign.value;
    }

    return { ...pickedDesign.value, size };
});

type Translate = (key: string, replacements?: Record<string, string>) => string;

const designSizeLabel = ($t: Translate): string => {
    const own = props.options.sizes.find(
        (option) => option.value === pickedDesign.value.size,
    );

    if (own === undefined) {
        return $t('carousels.page.same_as_design');
    }

    return $t('carousels.page.same_as_design_size', { size: own.label });
};

/** The preset the server takes: null for a template or the default design. */
const chosenPreset = (): CarouselPresetName | null => {
    if (selectedPreset.value === null) {
        return null;
    }

    return selectedPreset.value.value;
};

/** True when an imported thread's slides are signed by its author. */
const creditsAuthor = computed((): boolean => {
    if (importedThread.value === null) {
        return false;
    }

    if (credit.value !== 'author') {
        return false;
    }

    return true;
});

const authorHandleLine = (thread: ImportedThread): string => {
    return `@${thread.author_handle}`;
};

/** The thread author's profile photo id, '' when it could not be copied. */
const authorAvatarId = (thread: ImportedThread): string => {
    if (thread.author_avatar_id === null) {
        return '';
    }

    return thread.author_avatar_id;
};

/** The template's design, signed by the thread's author when credited. */
const design = computed((): CarouselDesign => {
    const base = templateDesign.value;

    if (!creditsAuthor.value || importedThread.value === null) {
        return base;
    }

    return {
        ...base,
        theme: {
            ...base.theme,
            author_name: importedThread.value.author_name,
            author_handle: authorHandleLine(importedThread.value),
            author_avatar_id: authorAvatarId(importedThread.value),
            author_verified: importedThread.value.author_verified,
            show_author: true,
        },
    };
});

const hasImportedThread = computed(
    (): boolean => importedThread.value !== null,
);

const importSummary = (
    $tChoice: (
        key: string,
        count: number,
        replacements?: Record<string, string>,
    ) => string,
): string => {
    if (importedThread.value === null) {
        return '';
    }

    const thread = importedThread.value;

    return $tChoice('carousels.page.import_summary', thread.post_count, {
        count: String(thread.post_count),
        handle: authorHandleLine(thread),
        network: sourceLabel(thread),
    });
};

const sourceLabel = (thread: ImportedThread): string => {
    if (thread.source === 'threads') {
        return 'Threads';
    }

    return 'X';
};

const authorCreditLabel = ($t: Translate): string => {
    if (importedThread.value === null) {
        return '';
    }

    return $t('carousels.page.credit_author', {
        name: importedThread.value.author_name,
        handle: authorHandleLine(importedThread.value),
    });
};

const templateCreditLabel = ($t: Translate): string => {
    const name = templateDesign.value.theme.author_name;

    if (blank(name)) {
        return $t('carousels.page.credit_template_unnamed');
    }

    return $t('carousels.page.credit_template', { name });
};

const normalizedHandle = (handle: string): string => {
    return handle.replace(/^@/, '').trim().toLowerCase();
};

/** Your own thread keeps your template's name; anyone else's credits them. */
const initialCredit = (thread: ImportedThread): CarouselCredit => {
    const templateHandle = normalizedHandle(
        templateDesign.value.theme.author_handle,
    );

    if (
        filled(templateHandle) &&
        templateHandle === normalizedHandle(thread.author_handle)
    ) {
        return 'template';
    }

    return 'author';
};

const hasTemplates = computed((): boolean => filled(props.templates));
const hasSourceText = computed((): boolean => filled(sourceText.value));
const hasRendered = computed((): boolean => filled(rendered.value));
const atSlideLimit = computed(
    (): boolean => slides.value.length >= props.limits.maxSlides,
);

const slideCountLabel = ($t: Translate): string => {
    return $t('carousels.page.slide_count', {
        count: String(slides.value.length),
        max: String(props.limits.maxSlides),
    });
};

const renderBlocker = computed((): string | null => {
    if (slides.value.length < props.limits.minSlides) {
        return trans('carousels.page.min_slides', {
            min: String(props.limits.minSlides),
        });
    }

    if (slides.value.some((slide) => blank(slide.heading))) {
        return trans('carousels.page.headings_required');
    }

    return null;
});

const canRender = computed((): boolean => renderBlocker.value === null);

/** The create and download buttons wait while one of them runs. */
const actionsDisabled = computed((): boolean => {
    if (!canRender.value) {
        return true;
    }

    return isBusy.value;
});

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

    return trans('carousels.page.download');
};

const split = (): void => {
    slides.value = splitIntoSlides(
        sourceText.value,
        props.limits.maxSlides,
        props.limits.headingMax,
    );
    importedThread.value = null;
    importNotice.value = null;
    rendered.value = [];
};

const applyImport = (result: CarouselThreadImportResult): void => {
    slides.value = result.slides.map((slide) =>
        newSlide(slide.heading, slide.body, importedPhoto(slide)),
    );
    sourceText.value = result.caption;
    importedThread.value = result.thread;
    importNotice.value = result.notice;
    credit.value = initialCredit(result.thread);
    rendered.value = [];
};

/** The name the server signs the slides with: null keeps the template's. */
const creditedName = (): string | null => {
    if (!creditsAuthor.value || importedThread.value === null) {
        return null;
    }

    return importedThread.value.author_name;
};

const creditedHandle = (): string | null => {
    if (!creditsAuthor.value || importedThread.value === null) {
        return null;
    }

    return authorHandleLine(importedThread.value);
};

const creditedAvatarId = (): string | null => {
    if (!creditsAuthor.value || importedThread.value === null) {
        return null;
    }

    return importedThread.value.author_avatar_id;
};

const creditedVerified = (): boolean => {
    if (!creditsAuthor.value || importedThread.value === null) {
        return false;
    }

    return importedThread.value.author_verified;
};

/** The caption, ending with a link to the original when it credits its author. */
const composerCaption = (): string => {
    const thread = importedThread.value;

    if (!creditsAuthor.value || thread === null || blank(thread.url)) {
        return sourceText.value;
    }

    const credit = trans('carousels.page.original_thread', {
        handle: authorHandleLine(thread),
        url: thread.url,
    });

    return `${sourceText.value}\n\n${credit}`;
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

const setPhoto = (index: number, photo: CarouselPhoto | null): void => {
    if (photo === null) {
        slides.value[index].image_id = null;
        slides.value[index].image_url = null;

        return;
    }

    slides.value[index].image_id = photo.id;
    slides.value[index].image_url = photo.url;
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

const firstError = (errors: Record<string, string | undefined>): string => {
    const message = Object.values(errors).find((value) => filled(value));

    if (message === undefined) {
        return trans('carousels.page.create_failed');
    }

    return message;
};

/** Renders the slides in a format; null when it failed (the error shows). */
const createCarousel = async (
    as: CarouselFormat,
): Promise<MediaItem[] | null> => {
    error.value = null;
    http.carousel_template_id = chosenTemplateId();
    http.preset = chosenPreset();
    http.size = chosenSize();
    http.format = as;
    http.author_name = creditedName();
    http.author_handle = creditedHandle();
    http.author_avatar_id = creditedAvatarId();
    http.author_verified = creditedVerified();
    http.slides = slidePayload(slides.value);

    try {
        const response = (await http.post(render.url())) as
            | { media: MediaItem[] }
            | undefined;

        if (response === undefined) {
            error.value = firstError(http.errors);

            return null;
        }

        rendered.value = response.media;

        return response.media;
    } catch (failure) {
        error.value = httpErrorMessage(
            failure,
            trans('carousels.page.create_failed'),
        );

        return null;
    }
};

const runAs = async <T,>(
    action: PendingAction,
    work: () => Promise<T>,
): Promise<T> => {
    pendingAction.value = action;

    try {
        return await work();
    } finally {
        pendingAction.value = null;
    }
};

/** Renders the slides in a format and downloads them: the PDF, or the images as one ZIP. */
const downloadAs = async (as: CarouselFormat): Promise<void> => {
    const media = await runAs(as, () => createCarousel(as));

    if (media === null) {
        return;
    }

    window.location.assign(
        download.url({ query: { media: media.map((item) => item.id) } }),
    );
};

const downloadPdf = (): void => {
    void downloadAs('pdf');
};

const downloadImages = (): void => {
    void downloadAs('images');
};

/** Renders, then opens the composer with the files and the pasted text. */
const openInComposer = async (): Promise<void> => {
    const media = await runAs('composer', () => createCarousel(format.value));

    if (media === null) {
        return;
    }

    openPostComposer({
        draft: {
            content: composerCaption(),
            media,
            scheduled_at: null,
            label_ids: [],
        },
    });
};
</script>

<template>
    <Head :title="$t('carousels.page.title')" />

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
                                <Label for="carousel-template">{{
                                    $t('carousels.page.template')
                                }}</Label>
                                <NativeSelect
                                    id="carousel-template"
                                    v-model="selectedTemplateId"
                                    data-testid="carousel-template-select"
                                >
                                    <optgroup
                                        :label="$t('carousels.page.built_in')"
                                    >
                                        <NativeSelectOption
                                            :value="DEFAULT_TEMPLATE"
                                        >
                                            {{
                                                $t(
                                                    'carousels.page.default_design',
                                                )
                                            }}
                                        </NativeSelectOption>
                                        <NativeSelectOption
                                            v-for="preset in presets"
                                            :key="preset.value"
                                            :value="presetValue(preset)"
                                        >
                                            {{ preset.label }}
                                        </NativeSelectOption>
                                    </optgroup>
                                    <optgroup
                                        v-if="hasTemplates"
                                        :label="
                                            $t('carousels.page.your_templates')
                                        "
                                    >
                                        <NativeSelectOption
                                            v-for="template in templates"
                                            :key="template.id"
                                            :value="template.id"
                                        >
                                            {{ template.name }}
                                        </NativeSelectOption>
                                    </optgroup>
                                </NativeSelect>
                            </div>
                            <div class="min-w-48 space-y-2">
                                <Label for="carousel-size">{{
                                    $t('carousels.page.size')
                                }}</Label>
                                <NativeSelect
                                    id="carousel-size"
                                    v-model="selectedSize"
                                    data-testid="carousel-size-select"
                                >
                                    <NativeSelectOption :value="DESIGN_SIZE">
                                        {{ designSizeLabel($t) }}
                                    </NativeSelectOption>
                                    <NativeSelectOption
                                        v-for="option in options.sizes"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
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
                                    {{ $t('brand_brain.entry.edit') }}
                                </Button>
                                <Button
                                    variant="outline"
                                    data-testid="carousel-template-new"
                                    @click="openNewTemplate"
                                >
                                    <IconPlus class="size-4" />
                                    {{ $t('carousels.page.new_template') }}
                                </Button>
                            </div>
                        </div>
                        <p
                            v-if="!hasTemplates"
                            class="text-sm text-muted-foreground"
                        >
                            {{ $t('carousels.page.templates_hint') }}
                        </p>
                    </section>

                    <CarouselThreadImport @imported="applyImport" />

                    <section
                        v-if="hasImportedThread"
                        class="space-y-3 rounded-xl border p-4"
                        data-testid="carousel-imported-thread"
                    >
                        <p
                            class="text-sm"
                            data-testid="carousel-import-summary"
                        >
                            {{ importSummary($tChoice) }}
                        </p>
                        <p
                            v-if="importNotice"
                            class="text-sm text-muted-foreground"
                            data-testid="carousel-import-notice"
                        >
                            {{ importNotice }}
                        </p>
                        <div class="space-y-2">
                            <Label for="carousel-credit">{{
                                $t('carousels.page.name_on_slides')
                            }}</Label>
                            <NativeSelect
                                id="carousel-credit"
                                v-model="credit"
                                data-testid="carousel-credit"
                            >
                                <NativeSelectOption value="author">
                                    {{ authorCreditLabel($t) }}
                                </NativeSelectOption>
                                <NativeSelectOption value="template">
                                    {{ templateCreditLabel($t) }}
                                </NativeSelectOption>
                            </NativeSelect>
                        </div>
                    </section>

                    <section class="space-y-3 rounded-xl border p-4">
                        <Label for="carousel-source">{{
                            $t('carousels.page.your_text')
                        }}</Label>
                        <Textarea
                            id="carousel-source"
                            v-model="sourceText"
                            rows="6"
                            :placeholder="
                                $t('carousels.page.source_placeholder')
                            "
                            data-testid="carousel-source"
                        />
                        <Button
                            variant="outline"
                            :disabled="!hasSourceText"
                            data-testid="carousel-split"
                            @click="split"
                        >
                            <IconScissors class="size-4" />
                            {{ $t('carousels.page.split') }}
                        </Button>
                    </section>

                    <section class="space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="font-heading text-base font-medium">
                                {{ $t('carousels.page.slides') }}
                            </h2>
                            <span
                                class="text-sm text-muted-foreground"
                                data-testid="carousel-slide-count"
                                >{{ slideCountLabel($t) }}</span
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
                            @photo="setPhoto(index, $event)"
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
                            {{ $t('carousels.page.add_slide') }}
                        </Button>
                    </section>

                    <section class="space-y-3 rounded-xl border p-4">
                        <div class="space-y-2">
                            <Label for="carousel-format">{{
                                $t('carousels.page.create_as')
                            }}</Label>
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
                                :disabled="actionsDisabled"
                                :loading="isPending('composer')"
                                data-testid="carousel-open-composer"
                                @click="openInComposer"
                            >
                                <IconSend class="size-4" />
                                {{ $t('carousels.page.create_open') }}
                            </Button>
                            <Button
                                variant="outline"
                                :disabled="actionsDisabled"
                                :loading="isPending('pdf')"
                                data-testid="carousel-download-pdf"
                                @click="downloadPdf"
                            >
                                <IconFileTypePdf class="size-4" />
                                {{ $t('carousels.page.download_pdf') }}
                            </Button>
                            <Button
                                variant="outline"
                                :disabled="actionsDisabled"
                                :loading="isPending('images')"
                                data-testid="carousel-download-images"
                                @click="downloadImages"
                            >
                                <IconFileZip class="size-4" />
                                {{ $t('carousels.page.download_images') }}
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
                        {{ $t('carousels.page.preview') }}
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
