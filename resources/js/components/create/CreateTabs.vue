<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { index as brandIndex } from '@/routes/app/create/brand';
import { index as carouselsIndex } from '@/routes/app/create/carousels';
import { index as feedsIndex } from '@/routes/app/create/feeds';
import { index as ideasIndex } from '@/routes/app/create/ideas';
import { index as mediaIndex } from '@/routes/app/create/media';
import { index as remixIndex } from '@/routes/app/create/remix';
import { index as savedIndex } from '@/routes/app/create/saved';
import { index as templatesIndex } from '@/routes/app/create/templates';
import type { SharedData } from '@/types';
import type { CreateTab } from '@/types/idea';

defineProps<{
    active: CreateTab;
}>();

interface Tab {
    key: CreateTab;
    href: () => string;
    /** A fixed English label (PostSensei tabs, DECISIONS.md 017); others are translated. */
    label?: string;
}

const page = usePage<SharedData>();

const BASE_TABS: Tab[] = [
    { key: 'ideas', href: () => ideasIndex.url() },
    { key: 'templates', href: () => templatesIndex.url() },
    { key: 'feeds', href: () => feedsIndex.url() },
    { key: 'saved', href: () => savedIndex.url(), label: 'Saved' },
];

const CAROUSELS_TAB: Tab = {
    key: 'carousels',
    href: () => carouselsIndex.url(),
    label: 'Carousels',
};

const MEDIA_TAB: Tab = {
    key: 'media',
    href: () => mediaIndex.url(),
    label: 'Media',
};

const REMIX_TAB: Tab = {
    key: 'remix',
    href: () => remixIndex.url(),
    label: 'Remix',
};

const BRAND_TAB: Tab = {
    key: 'brand',
    href: () => brandIndex.url(),
    label: 'Brand Brain',
};

const tabs = computed((): Tab[] => {
    if (!page.props.brandBrainEnabled) {
        return [...BASE_TABS, CAROUSELS_TAB, MEDIA_TAB];
    }

    return [...BASE_TABS, REMIX_TAB, CAROUSELS_TAB, MEDIA_TAB, BRAND_TAB];
});

const tabLabel = ($t: (key: string) => string, tab: Tab): string => {
    if (tab.label !== undefined) {
        return tab.label;
    }

    return $t(`create.tabs.${tab.key}`);
};

const tabClass = (active: CreateTab, tab: Tab): string => {
    if (active === tab.key) {
        return 'text-foreground';
    }

    return 'text-muted-foreground hover:text-foreground';
};

const ariaCurrent = (active: CreateTab, tab: Tab): 'page' | undefined => {
    if (active === tab.key) {
        return 'page';
    }

    return undefined;
};
</script>

<template>
    <div
        class="mx-4 flex min-w-0 shrink-0 items-center justify-between gap-x-4 shadow-[inset_0_-1px_0_var(--color-border-strong)] md:mx-8"
    >
        <nav
            class="flex min-w-0 gap-4 overflow-x-auto"
            :aria-label="$t('create.title')"
            data-testid="create-tabs"
        >
            <Link
                v-for="tab in tabs"
                :key="tab.key"
                :href="tab.href()"
                :aria-current="ariaCurrent(active, tab)"
                :data-testid="`create-tab-${tab.key}`"
                class="relative inline-flex h-[45px] shrink-0 items-center px-2 text-sm font-medium transition-control after:absolute after:inset-x-0.5 after:bottom-0 after:h-px after:bg-primary-text after:opacity-0 aria-[current=page]:after:opacity-100"
                :class="tabClass(active, tab)"
            >
                {{ tabLabel($t, tab) }}
            </Link>
        </nav>
        <div class="flex shrink-0 items-center gap-2 py-1">
            <slot name="filters" />
        </div>
    </div>
</template>
