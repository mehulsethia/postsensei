<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

import CarouselPreview from '@/components/create/carousels/CarouselPreview.vue';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Switch } from '@/components/ui/switch';
import { sampleSlides } from '@/lib/carousel';
import {
    destroy,
    store,
    update,
} from '@/routes/app/create/carousels/templates';
import type {
    CarouselDesign,
    CarouselLayout,
    CarouselsPageProps,
    CarouselTemplate,
    CarouselTheme,
} from '@/types/carousel';

/**
 * Creates or edits a carousel template: layout, slide size, colors, type
 * and the author line, with a live preview of sample slides.
 */
const props = defineProps<{
    template: CarouselTemplate | null;
    defaultTheme: CarouselTheme;
    options: CarouselsPageProps['options'];
}>();

const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{ saved: [] }>();

const confirmDeleteOpen = ref(false);
const previewSlides = sampleSlides();

const form = useForm({
    name: '',
    layout: 'bold' as CarouselLayout,
    size: 'portrait' as CarouselDesign['size'],
    theme: { ...props.defaultTheme },
});

const isEditing = computed((): boolean => props.template !== null);

const title = computed((): string => {
    if (isEditing.value) {
        return 'carousels.template_dialog.edit_title';
    }

    return 'carousels.template_dialog.new_title';
});

const design = computed(
    (): CarouselDesign => ({
        layout: form.layout,
        size: form.size,
        theme: form.theme,
    }),
);

const deleteDescription = (
    $t: (key: string, replacements?: Record<string, string>) => string,
): string => {
    if (props.template === null) {
        return '';
    }

    return $t('carousels.template_dialog.delete_description', {
        name: props.template.name,
    });
};

const fillForm = (): void => {
    form.clearErrors();

    if (props.template === null) {
        form.name = '';
        form.layout = 'bold';
        form.size = 'portrait';
        form.theme = { ...props.defaultTheme };

        return;
    }

    form.name = props.template.name;
    form.layout = props.template.layout;
    form.size = props.template.size;
    form.theme = { ...props.template.theme };
};

watch(open, (isOpen) => {
    if (isOpen) {
        fillForm();
    }
});

const layoutClass = (layout: CarouselLayout): string => {
    if (form.layout === layout) {
        return 'border-foreground bg-muted';
    }

    return 'border-border hover:bg-muted/50';
};

const pickLayout = (layout: CarouselLayout): void => {
    form.layout = layout;
};

const finish = (): void => {
    open.value = false;
    emit('saved');
};

const save = (): void => {
    if (props.template === null) {
        form.post(store.url(), { preserveScroll: true, onSuccess: finish });

        return;
    }

    form.put(update.url(props.template.id), {
        preserveScroll: true,
        onSuccess: finish,
    });
};

const cancel = (): void => {
    open.value = false;
};

const askToDelete = (): void => {
    confirmDeleteOpen.value = true;
};

const confirmDelete = (): void => {
    if (props.template === null) {
        return;
    }

    form.delete(destroy.url(props.template.id), {
        preserveScroll: true,
        onSuccess: () => {
            confirmDeleteOpen.value = false;
            finish();
        },
    });
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="max-h-[92vh] overflow-y-auto sm:max-w-5xl"
            data-testid="carousel-template-dialog"
        >
            <DialogHeader>
                <DialogTitle>{{ $t(title) }}</DialogTitle>
                <DialogDescription>
                    {{ $t('carousels.template_dialog.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-6 md:grid-cols-[1fr_320px]">
                <div class="space-y-5">
                    <div class="space-y-2">
                        <Label for="carousel-template-name">{{
                            $t('brand_brain.create_dialog.name')
                        }}</Label>
                        <Input
                            id="carousel-template-name"
                            v-model="form.name"
                            :placeholder="
                                $t('carousels.template_dialog.name_placeholder')
                            "
                            data-testid="carousel-template-name"
                        />
                        <p
                            v-if="form.errors.name"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label>{{
                            $t('carousels.template_dialog.layout')
                        }}</Label>
                        <div class="grid gap-2 sm:grid-cols-3">
                            <button
                                v-for="layout in options.layouts"
                                :key="layout.value"
                                type="button"
                                class="rounded-xl border p-3 text-left transition-colors"
                                :class="layoutClass(layout.value)"
                                :data-testid="`carousel-template-layout-${layout.value}`"
                                @click="pickLayout(layout.value)"
                            >
                                <span class="block text-sm font-medium">{{
                                    layout.label
                                }}</span>
                                <span
                                    class="mt-1 block text-xs text-muted-foreground"
                                    >{{ layout.description }}</span
                                >
                            </button>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="carousel-template-size">{{
                                $t('carousels.page.size')
                            }}</Label>
                            <NativeSelect
                                id="carousel-template-size"
                                v-model="form.size"
                                data-testid="carousel-template-size"
                            >
                                <NativeSelectOption
                                    v-for="size in options.sizes"
                                    :key="size.value"
                                    :value="size.value"
                                >
                                    {{ size.label }}
                                </NativeSelectOption>
                            </NativeSelect>
                        </div>
                        <div class="space-y-2">
                            <Label for="carousel-template-font">{{
                                $t('carousels.template_dialog.font')
                            }}</Label>
                            <NativeSelect
                                id="carousel-template-font"
                                v-model="form.theme.font"
                                data-testid="carousel-template-font"
                            >
                                <NativeSelectOption
                                    v-for="font in options.fonts"
                                    :key="font.value"
                                    :value="font.value"
                                >
                                    {{ font.label }}
                                </NativeSelectOption>
                            </NativeSelect>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="space-y-2">
                            <Label for="carousel-template-background">{{
                                $t('carousels.template_dialog.background')
                            }}</Label>
                            <input
                                id="carousel-template-background"
                                v-model="form.theme.background"
                                type="color"
                                class="h-10 w-full cursor-pointer rounded-md border"
                                data-testid="carousel-template-background"
                            />
                        </div>
                        <div class="space-y-2">
                            <Label for="carousel-template-text">{{
                                $t('carousels.template_dialog.text')
                            }}</Label>
                            <input
                                id="carousel-template-text"
                                v-model="form.theme.text"
                                type="color"
                                class="h-10 w-full cursor-pointer rounded-md border"
                                data-testid="carousel-template-text"
                            />
                        </div>
                        <div class="space-y-2">
                            <Label for="carousel-template-accent">{{
                                $t('carousels.template_dialog.accent')
                            }}</Label>
                            <input
                                id="carousel-template-accent"
                                v-model="form.theme.accent"
                                type="color"
                                class="h-10 w-full cursor-pointer rounded-md border"
                                data-testid="carousel-template-accent"
                            />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="carousel-template-author-name">{{
                                $t('carousels.template_dialog.your_name')
                            }}</Label>
                            <Input
                                id="carousel-template-author-name"
                                v-model="form.theme.author_name"
                                data-testid="carousel-template-author-name"
                            />
                        </div>
                        <div class="space-y-2">
                            <Label for="carousel-template-author-handle">{{
                                $t('carousels.template_dialog.handle')
                            }}</Label>
                            <Input
                                id="carousel-template-author-handle"
                                v-model="form.theme.author_handle"
                                placeholder="@you"
                                data-testid="carousel-template-author-handle"
                            />
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center gap-2">
                            <Switch
                                id="carousel-template-show-author"
                                v-model="form.theme.show_author"
                                data-testid="carousel-template-show-author"
                            />
                            <Label for="carousel-template-show-author">{{
                                $t('carousels.template_dialog.show_author')
                            }}</Label>
                        </div>
                        <div class="flex items-center gap-2">
                            <Switch
                                id="carousel-template-show-numbers"
                                v-model="form.theme.show_page_numbers"
                                data-testid="carousel-template-show-numbers"
                            />
                            <Label for="carousel-template-show-numbers">{{
                                $t('carousels.template_dialog.show_numbers')
                            }}</Label>
                        </div>
                        <div class="flex items-center gap-2">
                            <Switch
                                id="carousel-template-show-swipe"
                                v-model="form.theme.show_swipe_hint"
                                data-testid="carousel-template-show-swipe"
                            />
                            <Label for="carousel-template-show-swipe">{{
                                $t('carousels.template_dialog.show_swipe')
                            }}</Label>
                        </div>
                    </div>
                </div>

                <div
                    class="max-h-[60vh] [scrollbar-gutter:stable] overflow-y-auto"
                >
                    <CarouselPreview :design="design" :slides="previewSlides" />
                </div>
            </div>

            <DialogFooter class="gap-2">
                <Button
                    variant="outline"
                    data-testid="carousel-template-cancel"
                    @click="cancel"
                >
                    {{ $t('common.cancel') }}
                </Button>
                <Button
                    v-if="isEditing"
                    variant="ghost"
                    class="text-destructive"
                    data-testid="carousel-template-delete"
                    @click="askToDelete"
                >
                    {{ $t('carousels.template_dialog.delete') }}
                </Button>
                <Button
                    :loading="form.processing"
                    data-testid="carousel-template-save"
                    @click="save"
                >
                    {{ $t('carousels.template_dialog.save') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <AlertDialog v-model:open="confirmDeleteOpen">
        <AlertDialogContent data-testid="carousel-template-delete-dialog">
            <AlertDialogHeader>
                <AlertDialogTitle>{{
                    $t('carousels.template_dialog.delete_title')
                }}</AlertDialogTitle>
                <AlertDialogDescription>{{
                    deleteDescription($t)
                }}</AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>{{ $t('common.cancel') }}</AlertDialogCancel>
                <Button
                    variant="destructive"
                    :loading="form.processing"
                    data-testid="carousel-template-delete-confirm"
                    @click="confirmDelete"
                >
                    {{ $t('carousels.template_dialog.delete_confirm') }}
                </Button>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
