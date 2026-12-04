<script setup lang="ts">
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { getPlatformLabel } from '@/composables/usePlatformLogo';
import { NETWORKS } from '@/lib/landing';

/**
 * Every network PostSensei publishes to, as a row that drifts sideways. The row is drawn twice
 * so the loop has no seam; the copy is hidden from screen readers.
 */
const COPIES: { id: string; hidden: boolean }[] = [
    { id: 'shown', hidden: false },
    { id: 'loop', hidden: true },
];
</script>

<template>
    <section
        class="py-12"
        aria-labelledby="landing-networks-title"
        data-testid="landing-networks"
    >
        <p
            id="landing-networks-title"
            class="text-center text-sm font-medium text-muted-foreground"
        >
            Publishes to 13 networks
        </p>
        <div
            class="mt-6 flex overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_12%,black_88%,transparent)]"
        >
            <ul
                v-for="copy in COPIES"
                :key="copy.id"
                class="landing-marquee flex shrink-0 gap-3 pr-3"
                :aria-hidden="copy.hidden"
            >
                <li
                    v-for="network in NETWORKS"
                    :key="network"
                    class="flex items-center gap-2.5 rounded-full border border-border bg-card py-2 pr-4 pl-2 text-sm font-medium whitespace-nowrap"
                >
                    <PlatformBrandIcon
                        :platform="network"
                        colored
                        class="size-6"
                    />
                    {{ getPlatformLabel(network) }}
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .landing-marquee {
        animation: landing-marquee 45s linear infinite;
    }
}

@keyframes landing-marquee {
    to {
        transform: translateX(-100%);
    }
}
</style>
