<script setup lang="ts">
import { IconArrowDown, IconArrowUp, IconTrash } from '@tabler/icons-vue';
import { computed } from 'vue';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { CarouselSlide } from '@/types/carousel';

const props = defineProps<{
    slide: CarouselSlide;
    index: number;
    total: number;
}>();

const emit = defineEmits<{
    heading: [value: string];
    body: [value: string];
    moveUp: [];
    moveDown: [];
    remove: [];
}>();

const number = computed((): number => props.index + 1);
const isFirst = computed((): boolean => props.index === 0);
const isLast = computed((): boolean => props.index === props.total - 1);

const slideLabel = computed((): string => {
    if (isFirst.value) {
        return `Slide ${number.value} · cover`;
    }

    return `Slide ${number.value}`;
});

const headingPlaceholder = computed((): string => {
    if (isFirst.value) {
        return 'The hook that makes people swipe';
    }

    return 'One idea per slide';
});

const updateHeading = (value: string | number): void => {
    emit('heading', String(value));
};

const updateBody = (value: string | number): void => {
    emit('body', String(value));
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
            <span class="text-sm font-medium">{{ slideLabel }}</span>
            <div class="flex items-center gap-1">
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Move slide up"
                    :disabled="isFirst"
                    :data-testid="`carousel-slide-${index}-up`"
                    @click="moveUp"
                >
                    <IconArrowUp class="size-4" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Move slide down"
                    :disabled="isLast"
                    :data-testid="`carousel-slide-${index}-down`"
                    @click="moveDown"
                >
                    <IconArrowDown class="size-4" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Remove slide"
                    :data-testid="`carousel-slide-${index}-remove`"
                    @click="remove"
                >
                    <IconTrash class="size-4" />
                </Button>
            </div>
        </div>
        <Input
            :model-value="slide.heading"
            :placeholder="headingPlaceholder"
            :data-testid="`carousel-slide-${index}-heading`"
            @update:model-value="updateHeading"
        />
        <Textarea
            :model-value="slide.body"
            rows="3"
            placeholder="Optional. Blank line for a new paragraph, '- ' for a list, **word** to highlight."
            :data-testid="`carousel-slide-${index}-body`"
            @update:model-value="updateBody"
        />
    </div>
</template>
