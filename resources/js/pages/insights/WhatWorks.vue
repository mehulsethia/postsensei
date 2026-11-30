<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { IconArrowLeft, IconBulb, IconChartBar } from '@tabler/icons-vue';
import { computed } from 'vue';

import EmptyState from '@/components/EmptyState.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { blank, filled } from '@/lib/helpers';
import { insights } from '@/routes/app';
import { whatWorks } from '@/routes/app/insights';
import type {
    WhatWorksDimension,
    WhatWorksGroup,
    WhatWorksPageProps,
} from '@/types/what-works';

/**
 * Insights > What works (PostSensei milestone 8): which formats,
 * openings, lengths, labels, hashtags and days do best. Claude reads the
 * same report (get-what-works-tool). English only (DECISIONS.md 017).
 */
const props = defineProps<WhatWorksPageProps>();

const SECTIONS: { key: WhatWorksDimension; title: string; hint: string }[] = [
    { key: 'hook', title: 'Openings', hint: 'How your first line starts.' },
    {
        key: 'format',
        title: 'Formats',
        hint: 'Text, images, video, carousels.',
    },
    {
        key: 'label',
        title: 'Labels',
        hint: 'Your pillars, as the labels you give posts.',
    },
    { key: 'length', title: 'Length', hint: 'How long the post is.' },
    {
        key: 'hashtag',
        title: 'Hashtags',
        hint: 'Hashtags used at least twice rank first.',
    },
    {
        key: 'weekday',
        title: 'Days',
        hint: 'The day the post went out, in your time zone.',
    },
];

const hasPosts = computed((): boolean => props.report.posts > 0);
const hasFindings = computed((): boolean => filled(props.report.findings));

const summary = computed((): string => {
    if (props.report.average_engagement === null) {
        return '';
    }

    return `${props.report.posts} posts with numbers in the last ${props.report.period} days, ${props.report.average_engagement} interactions each on average.`;
});

const groupsOf = (key: WhatWorksDimension): WhatWorksGroup[] =>
    props.report.groups[key];

const hasGroups = (key: WhatWorksDimension): boolean =>
    !blank(props.report.groups[key]);

const liftLabel = (group: WhatWorksGroup): string => {
    if (group.lift === null) {
        return '';
    }

    return `${group.lift}x`;
};

const liftClass = (group: WhatWorksGroup): string => {
    if (!group.reliable) {
        return 'text-muted-foreground';
    }

    if (group.lift !== null && group.lift >= 1.1) {
        return 'font-semibold text-success-text';
    }

    if (group.lift !== null && group.lift < 0.9) {
        return 'text-destructive';
    }

    return 'text-foreground';
};

const barStyle = (
    group: WhatWorksGroup,
    key: WhatWorksDimension,
): Record<string, string> => {
    const top = Math.max(
        1,
        ...props.report.groups[key].map((entry) => entry.average_engagement),
    );

    return {
        width: `${Math.max(4, Math.round((group.average_engagement / top) * 100))}%`,
    };
};

const postsLabel = (group: WhatWorksGroup): string => {
    if (group.posts === 1) {
        return '1 post';
    }

    return `${group.posts} posts`;
};

const periodClass = (period: number): string => {
    if (props.report.period === period) {
        return 'bg-primary-selected text-primary-text';
    }

    return 'hover:bg-accent';
};

const pickPeriod = (period: number): void => {
    router.get(
        whatWorks.url({ query: { period } }),
        {},
        { preserveScroll: true, replace: true },
    );
};
</script>

<template>
    <Head title="What works" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Button variant="ghost" size="icon" as-child>
                    <Link :href="insights.url()" aria-label="Back to Insights">
                        <IconArrowLeft class="size-4" />
                    </Link>
                </Button>
                <h1 class="font-heading text-lg font-medium">What works</h1>
            </div>
        </template>

        <div
            class="space-y-6 px-4 pt-2 pb-12 md:px-8"
            data-testid="what-works-page"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p
                    class="text-sm text-muted-foreground"
                    data-testid="what-works-summary"
                >
                    {{ summary }}
                </p>
                <div class="flex gap-1 rounded-full border p-1">
                    <button
                        v-for="period in periods"
                        :key="period"
                        type="button"
                        class="rounded-full px-3 py-1 text-sm"
                        :class="periodClass(period)"
                        :data-testid="`what-works-period-${period}`"
                        @click="pickPeriod(period)"
                    >
                        {{ period }} days
                    </button>
                </div>
            </div>

            <EmptyState
                v-if="!hasPosts"
                :icon="IconChartBar"
                title="Not enough numbers yet"
                description="What works fills in once your published posts have numbers from the networks. Connect your channels and keep posting."
                data-testid="what-works-empty"
            />

            <template v-else>
                <section
                    v-if="hasFindings"
                    class="space-y-2 rounded-xl bg-primary-subtle p-5"
                    data-testid="what-works-findings"
                >
                    <h2
                        class="flex items-center gap-2 font-heading text-base font-medium"
                    >
                        <IconBulb class="size-4" />
                        What to do more of
                    </h2>
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        <li v-for="finding in report.findings" :key="finding">
                            {{ finding }}
                        </li>
                    </ul>
                    <p class="text-xs text-muted-foreground">
                        Claude reads this before writing for you.
                    </p>
                </section>

                <div class="grid gap-6 lg:grid-cols-2">
                    <section
                        v-for="section in SECTIONS"
                        :key="section.key"
                        class="space-y-3 rounded-xl border p-5"
                        :data-testid="`what-works-${section.key}`"
                    >
                        <div>
                            <h2 class="font-heading text-base font-medium">
                                {{ section.title }}
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                {{ section.hint }}
                            </p>
                        </div>
                        <p
                            v-if="!hasGroups(section.key)"
                            class="text-sm text-muted-foreground"
                        >
                            Nothing to compare yet.
                        </p>
                        <ul v-else class="space-y-2.5">
                            <li
                                v-for="group in groupsOf(section.key)"
                                :key="group.name"
                                class="space-y-1"
                            >
                                <div
                                    class="flex items-baseline justify-between gap-3 text-sm"
                                >
                                    <span class="min-w-0 truncate">{{
                                        group.name
                                    }}</span>
                                    <span class="shrink-0 tabular-nums">
                                        <span :class="liftClass(group)">{{
                                            liftLabel(group)
                                        }}</span>
                                        <span
                                            class="ml-2 text-xs text-muted-foreground"
                                            >{{ postsLabel(group) }}</span
                                        >
                                    </span>
                                </div>
                                <div class="h-1.5 rounded-full bg-muted">
                                    <div
                                        class="h-1.5 rounded-full bg-primary"
                                        :style="barStyle(group, section.key)"
                                    />
                                </div>
                            </li>
                        </ul>
                    </section>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
