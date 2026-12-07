<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import {
    IconArrowDown,
    IconArrowUp,
    IconPhoto,
    IconTrash,
    IconX,
} from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed, ref, useTemplateRef } from 'vue';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { httpErrorMessage } from '@/lib/brandBrain';
import { filled } from '@/lib/helpers';
import { store as storePhoto } from '@/routes/app/create/carousels/photos';
import type { CarouselPhoto, CarouselSlide } from '@/types/carousel';

const props = defineProps<{
    slide: CarouselSlide;
    index: number;
    total: number;
}>();

const emit = defineEmits<{
    heading: [value: string];
    body: [value: string];
    photo: [value: CarouselPhoto | null];
    moveUp: [];
    moveDown: [];
    remove: [];
}>();

const number = computed((): number => props.index + 1);
const isFirst = computed((): boolean => props.index === 0);
const isLast = computed((): boolean => props.index === props.total - 1);

const slideLabel = (
    $t: (key: string, replacements?: Record<string, string>) => string,
): string => {
    if (isFirst.value) {
        return $t('carousels.slide.cover', { number: String(number.value) });
    }

    return $t('carousels.slide.number', { number: String(number.value) });
};

const headingPlaceholder = computed((): string => {
    if (isFirst.value) {
        return 'carousels.slide.cover_placeholder';
    }

    return 'carousels.slide.heading_placeholder';
});

const updateHeading = (value: string | number): void => {
    emit('heading', String(value));
};

const updateBody = (value: string | number): void => {
    emit('body', String(value));
};

const photoInput = useTemplateRef<HTMLInputElement>('photoInput');
const photoError = ref<string | null>(null);
const upload = useHttp({ photo: null as File | null });

const hasPhoto = computed((): boolean => filled(props.slide.image_url));

const photoSrc = computed((): string | undefined => {
    if (props.slide.image_url === null) {
        return undefined;
    }

    return props.slide.image_url;
});

const photoErrorMessage = computed((): string | null => {
    if (filled(photoError.value)) {
        return photoError.value;
    }

    if (filled(upload.errors.photo)) {
        return upload.errors.photo;
    }

    return null;
});

const choosePhoto = (): void => {
    photoInput.value?.click();
};

const uploadPhoto = async (event: Event): Promise<void> => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.item(0);

    input.value = '';

    if (file === null || file === undefined) {
        return;
    }

    photoError.value = null;
    upload.photo = file;

    try {
        const photo = (await upload.post(storePhoto.url())) as
            | CarouselPhoto
            | undefined;

        if (photo === undefined) {
            return;
        }

        emit('photo', photo);
    } catch (failure) {
        photoError.value = httpErrorMessage(
            failure,
            trans('carousels.slide.photo_failed'),
        );
    }
};

const removePhoto = (): void => {
    emit('photo', null);
};

const moveUp = (): void => {
    emit('moveUp');
};

const moveDown = (): void => {
    emit('moveDown');
};

const remove = (): void => {
    emit('remove');
};
</script>

<template>
    <div
        class="space-y-3 rounded-xl border bg-card p-4"
        :data-testid="`carousel-slide-${index}`"
    >
        <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-medium">{{ slideLabel($t) }}</span>
            <div class="flex items-center gap-1">
                <Button
                    variant="ghost"
                    size="icon"
                    :aria-label="$t('carousels.slide.move_up')"
                    :disabled="isFirst"
                    :data-testid="`carousel-slide-${index}-up`"
                    @click="moveUp"
                >
                    <IconArrowUp class="size-4" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    :aria-label="$t('carousels.slide.move_down')"
                    :disabled="isLast"
                    :data-testid="`carousel-slide-${index}-down`"
                    @click="moveDown"
                >
                    <IconArrowDown class="size-4" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    :aria-label="$t('carousels.slide.remove')"
                    :data-testid="`carousel-slide-${index}-remove`"
                    @click="remove"
                >
                    <IconTrash class="size-4" />
                </Button>
            </div>
        </div>
        <Input
            :model-value="slide.heading"
            :placeholder="$t(headingPlaceholder)"
            :data-testid="`carousel-slide-${index}-heading`"
            @update:model-value="updateHeading"
        />
        <Textarea
            :model-value="slide.body"
            rows="3"
            :placeholder="$t('carousels.slide.body_placeholder')"
            :data-testid="`carousel-slide-${index}-body`"
            @update:model-value="updateBody"
        />
        <div class="flex flex-wrap items-center gap-3">
            <div
                v-if="hasPhoto"
                class="relative size-16 overflow-hidden rounded-lg border bg-muted"
            >
                <img
                    :src="photoSrc"
                    alt=""
                    class="size-full object-cover"
                    :data-testid="`carousel-slide-${index}-photo`"
                />
            </div>
            <Button
                v-if="hasPhoto"
                variant="ghost"
                size="sm"
                :data-testid="`carousel-slide-${index}-photo-remove`"
                @click="removePhoto"
            >
                <IconX class="size-4" />
                {{ $t('carousels.slide.remove_photo') }}
            </Button>
            <Button
                v-else
                variant="outline"
                size="sm"
                :loading="upload.processing"
                :data-testid="`carousel-slide-${index}-photo-add`"
                @click="choosePhoto"
            >
                <IconPhoto class="size-4" />
                {{ $t('carousels.slide.add_photo') }}
            </Button>
            <input
                ref="photoInput"
                type="file"
                accept="image/*"
                class="hidden"
                :data-testid="`carousel-slide-${index}-photo-input`"
                @change="uploadPhoto"
            />
            <p
                v-if="photoErrorMessage"
                class="text-sm text-destructive"
                :data-testid="`carousel-slide-${index}-photo-error`"
            >
                {{ photoErrorMessage }}
            </p>
        </div>
    </div>
</template>
