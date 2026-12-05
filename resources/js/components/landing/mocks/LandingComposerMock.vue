<script setup lang="ts">
import { IconCheck, IconClock, IconSparkles } from '@tabler/icons-vue';
import { computed } from 'vue';

import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import {
    COMPOSER_SOURCE,
    COMPOSER_VERSIONS,
    type NetworkVersion,
} from '@/lib/landing';
import { Platform } from '@/types/platform';

/**
 * The composer as a card: the idea written once, and its version for each network. The open
 * accordion point adds the thread and poll, or the approval, to the same cards.
 */
const props = defineProps<{
    active: number;
}>();

const POLL_OPTIONS: { label: string; share: string }[] = [
    { label: 'Activation rate', share: '38%' },
    { label: 'How it felt', share: '62%' },
];

const showsThread = computed((): boolean => props.active === 1);

const showsApproval = computed((): boolean => props.active === 2);

const isThreadVersion = (version: NetworkVersion): boolean =>
    version.platform === Platform.Bluesky;

const showsPoll = (version: NetworkVersion): boolean => {
    if (!showsThread.value) {
        return false;
    }

    return version.platform === Platform.Threads;
};

const showsThreadSteps = (version: NetworkVersion): boolean => {
    if (!showsThread.value) {
        return false;
    }

    return isThreadVersion(version);
};

const versionStyle = (index: number): Record<string, string> => ({
    animationDelay: `${index * 140}ms`,
});

const pollBarStyle = (share: string): Record<string, string> => ({
    width: share,
});
</script>

<template>
    <div class="w-full max-w-lg space-y-3" aria-hidden="true">
        <div
            class="rounded-2xl border border-border bg-background p-4 shadow-[0_30px_60px_-30px_rgb(22_22_22/0.3)]"
        >
            <div class="flex items-center gap-2 text-xs text-muted-foreground">
                <span
                    class="rounded-full bg-primary px-2 py-0.5 font-semibold text-primary-strong"
                    >3 channels</span
                >
                Write once
                <span class="ml-auto flex items-center gap-1 text-primary-text">
                    <IconSparkles class="size-3.5" />
                    Versions by your AI
                </span>
            </div>
            <p class="mt-3 text-sm leading-relaxed">{{ COMPOSER_SOURCE }}</p>
        </div>

        <div
            v-for="(version, index) in COMPOSER_VERSIONS"
            :key="version.platform"
            class="landing-rise ml-6 rounded-2xl border border-border bg-card p-4 shadow-sm"
            :style="versionStyle(index)"
        >
            <div class="flex items-center gap-2">
                <PlatformBrandIcon
                    :platform="version.platform"
                    colored
                    class="size-4"
                />
                <span class="text-xs font-semibold">{{ version.label }}</span>
                <span
                    v-if="showsApproval"
                    class="ml-auto flex items-center gap-1 rounded-full bg-landing-sand px-2 py-0.5 text-[0.68rem] font-medium"
                >
                    <IconClock class="size-3" />
                    Pending approval
                </span>
            </div>
            <p class="mt-2 text-sm leading-snug text-muted-foreground">
                {{ version.text }}
            </p>

            <div v-if="showsThreadSteps(version)" class="mt-3 flex gap-1.5">
                <span class="h-1.5 flex-1 rounded-full bg-primary-strong" />
                <span class="h-1.5 flex-1 rounded-full bg-border-strong" />
                <span class="h-1.5 flex-1 rounded-full bg-border-strong" />
            </div>

            <div v-if="showsPoll(version)" class="mt-3 space-y-1.5">
                <div
                    v-for="option in POLL_OPTIONS"
                    :key="option.label"
                    class="relative overflow-hidden rounded-lg border border-border px-2.5 py-1 text-xs"
                >
                    <span
                        class="absolute inset-y-0 left-0 bg-landing-lime"
                        :style="pollBarStyle(option.share)"
                    />
                    <span class="relative flex justify-between">
                        {{ option.label }}
                        <span class="font-semibold">{{ option.share }}</span>
                    </span>
                </div>
            </div>

            <div v-if="showsApproval" class="mt-3 flex justify-end gap-2">
                <span
                    class="rounded-full border border-border px-3 py-1 text-xs"
                    >Reject</span
                >
                <span
                    class="flex items-center gap-1 rounded-full bg-primary px-3 py-1 text-xs font-medium text-primary-strong"
                >
                    <IconCheck class="size-3.5" />
                    Approve
                </span>
            </div>
        </div>
    </div>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .landing-rise {
        animation: landing-rise 600ms cubic-bezier(0.2, 0.8, 0.2, 1) both;
    }
}

@keyframes landing-rise {
    from {
        opacity: 0;
        transform: translateY(12px);
    }

    to {
        opacity: 1;
        transform: none;
    }
}
</style>
