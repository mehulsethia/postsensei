<script setup lang="ts">
import {
    IconArrowsShuffle,
    IconBookmarkFilled,
    IconBrandChrome,
    IconCircleCheckFilled,
} from '@tabler/icons-vue';
import { computed } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { FRAMEWORKS, REMIX_DRAFT, SAVED_SAMPLES } from '@/lib/landing';

/**
 * Create > Saved and Remix as cards: posts saved from other networks, the extension's popup
 * while saving, and your own draft from the picked post. The open accordion point leads.
 */
const props = defineProps<{
    active: number;
}>();

const SHOWN_FRAMEWORKS = FRAMEWORKS.slice(0, 6);

const PICKED_FRAMEWORK = 'PAS';

const showsExtension = computed((): boolean => props.active === 0);

const remixClass = computed((): string => {
    if (props.active === 0) {
        return 'opacity-50';
    }

    return 'opacity-100';
});

const draftClass = computed((): string => {
    if (props.active === 1) {
        return 'ring-4 ring-primary/60';
    }

    return '';
});

const frameworkClass = (framework: string): string => {
    if (framework !== PICKED_FRAMEWORK) {
        return 'border-border bg-card text-muted-foreground';
    }

    if (props.active === 2) {
        return 'border-primary-strong bg-primary text-primary-strong scale-110';
    }

    return 'border-primary-strong bg-primary-subtle text-foreground';
};

const savedClass = (index: number): string => {
    if (index === 0) {
        return 'border-primary-strong/60 bg-card shadow-md';
    }

    return 'border-border bg-card/80';
};
</script>

<template>
    <div class="relative w-full max-w-lg" aria-hidden="true">
        <div class="grid gap-3 sm:grid-cols-[0.9fr_1.1fr]">
            <div
                class="rounded-2xl border border-border bg-background p-3.5 shadow-[0_30px_60px_-30px_rgb(22_22_22/0.3)]"
            >
                <p class="flex items-center gap-1.5 text-sm font-bold">
                    <IconBookmarkFilled class="size-4 text-primary-text" />
                    Saved
                </p>
                <ul class="mt-3 space-y-2">
                    <li
                        v-for="(sample, index) in SAVED_SAMPLES"
                        :key="sample.text"
                        class="rounded-xl border p-2.5 transition-all"
                        :class="savedClass(index)"
                    >
                        <p
                            class="flex items-center gap-1.5 text-[0.68rem] text-muted-foreground"
                        >
                            <PlatformBrandIcon
                                :platform="sample.platform"
                                colored
                                class="size-3.5"
                            />
                            {{ sample.author }}
                        </p>
                        <p class="mt-1 text-xs leading-snug">
                            {{ sample.text }}
                        </p>
                    </li>
                </ul>
            </div>

            <div
                class="rounded-2xl border border-border bg-background p-3.5 shadow-[0_30px_60px_-30px_rgb(22_22_22/0.3)] transition-opacity duration-500"
                :class="remixClass"
            >
                <p class="flex items-center gap-1.5 text-sm font-bold">
                    <IconArrowsShuffle class="size-4 text-primary-text" />
                    Remix
                </p>
                <div class="mt-3 flex flex-wrap gap-1">
                    <span
                        v-for="framework in SHOWN_FRAMEWORKS"
                        :key="framework"
                        class="rounded-full border px-2 py-0.5 text-[0.66rem] font-medium transition-all duration-300"
                        :class="frameworkClass(framework)"
                        >{{ framework }}</span
                    >
                </div>
                <div
                    class="mt-3 rounded-xl bg-card p-3 text-xs leading-relaxed shadow-sm transition-shadow duration-500"
                    :class="draftClass"
                >
                    <p
                        class="mb-1.5 text-[0.66rem] font-semibold text-primary-text"
                    >
                        Your take
                    </p>
                    {{ REMIX_DRAFT }}
                </div>
            </div>
        </div>

        <Transition name="landing-fade">
            <div
                v-if="showsExtension"
                class="absolute -right-2 -bottom-10 w-56 rounded-2xl border border-border bg-card p-3 shadow-xl sm:-right-6"
            >
                <p
                    class="flex items-center gap-1.5 text-[0.7rem] text-muted-foreground"
                >
                    <IconBrandChrome class="size-3.5" />
                    PostSensei extension
                </p>
                <div class="mt-2 flex items-center gap-2">
                    <AppLogo variant="mark" class="text-base" />
                    <p class="text-xs font-semibold">3 posts on this page</p>
                </div>
                <p
                    class="mt-2 flex items-center gap-1.5 rounded-lg bg-success-subtle px-2 py-1.5 text-[0.7rem] font-medium text-success-text"
                >
                    <IconCircleCheckFilled class="size-3.5" />
                    Saved: 3 new
                </p>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.landing-fade-enter-active,
.landing-fade-leave-active {
    transition:
        opacity 300ms ease,
        transform 300ms ease;
}

.landing-fade-enter-from,
.landing-fade-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}
</style>
