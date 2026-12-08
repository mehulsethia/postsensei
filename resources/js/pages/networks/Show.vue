<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowDown, IconArrowUpRight, IconRepeat } from '@tabler/icons-vue';
import { computed } from 'vue';

import ComingSoonPill from '@/components/landing/ComingSoonPill.vue';
import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import LandingFaq from '@/components/landing/LandingFaq.vue';
import LandingFeature from '@/components/landing/LandingFeature.vue';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingHeader from '@/components/landing/LandingHeader.vue';
import NetworkAiBand from '@/components/landing/networks/NetworkAiBand.vue';
import NetworkHero from '@/components/landing/networks/NetworkHero.vue';
import NetworkPanel from '@/components/landing/networks/NetworkPanel.vue';
import NetworkPoints from '@/components/landing/networks/NetworkPoints.vue';
import NetworkTile from '@/components/landing/networks/NetworkTile.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { useComingSoon } from '@/composables/useComingSoon';
import { getPlatformLabel } from '@/composables/usePlatformLogo';
import { filled } from '@/lib/helpers';
import {
    findNetwork,
    type MarketingNetwork,
    otherNetworks,
    SAMPLE_METRIC_CHANGES,
    SAMPLE_METRIC_VALUES,
    SAMPLE_QUEUE,
} from '@/lib/networks';
import { show as networkShow, index as networksIndex } from '@/routes/networks';
import { Platform, type PlatformValue } from '@/types/platform';

/** One social network's page at `/channels/{network}` (English only, DECISIONS.md 017). */
const props = defineProps<{
    network: string;
    sourceCodeUrl: string;
    docsUrl: string;
    privacyUrl: string;
    termsUrl: string;
}>();

const FEATURE_TINTS = [
    'bg-landing-sky',
    'bg-landing-sand',
    'bg-landing-sage',
    'bg-landing-lime',
];

const REPURPOSE_SOURCES = [Platform.Instagram, Platform.Facebook];

const current = computed((): MarketingNetwork => findNetwork(props.network));

const title = computed((): string => `${current.value.title} | PostSensei`);

const metrics = computed((): string[] => {
    if (current.value.metrics === null) {
        return [];
    }

    return current.value.metrics;
});

const hasMetrics = computed((): boolean => filled(metrics.value));

const others = computed((): MarketingNetwork[] =>
    otherNetworks(current.value.slug),
);

const analyticsHeading = computed(
    (): string => `${current.value.name} analytics, next to every network`,
);

const analyticsBody = computed(
    (): string =>
        `PostSensei reads your ${current.value.name} numbers for every post and shows them in one report with your other networks, compared with the period before.`,
);

const analyticsPoints = computed((): string[] => [
    `${metrics.value.length} metrics for every post`,
    'Your top posts, and the change from the period before',
    'Ask your AI what worked and plan from it',
]);

const queueHeading = computed(
    (): string => `Post to ${current.value.name} at your best times`,
);

const queueBody = computed(
    (): string =>
        `Set the days and times your ${current.value.name} posts go out. Add a post to the queue and it takes the next free slot.`,
);

const QUEUE_POINTS = [
    'Times for each day of the week, in the channel’s time zone',
    'Add to the queue, or put a post first',
    'A weekly goal to keep you posting',
];

const repurposeHeading = computed((): string => {
    if (current.value.platform === Platform.Instagram) {
        return 'Send every new Reel to your other networks';
    }

    return `Send every new Reel to ${current.value.name} on its own`;
});

/** Instagram is the source, so its page sends Reels to other networks. */
/** Where an Instagram Reel can go; only the networks live today are shown. */
const REPURPOSE_FROM_INSTAGRAM: PlatformValue[] = [
    Platform.TikTok,
    Platform.YouTube,
    Platform.Threads,
    Platform.Facebook,
    Platform.LinkedIn,
];

const { availableOf, availableNames, isComingSoon } = useComingSoon();

const networkIsComingSoon = (network: MarketingNetwork): boolean =>
    isComingSoon(network.platform);

const repurposeDestinations = computed(
    (): { platform: PlatformValue; name: string }[] => {
        if (current.value.platform === Platform.Instagram) {
            return availableOf(REPURPOSE_FROM_INSTAGRAM).map((platform) => ({
                platform,
                name: getPlatformLabel(platform),
            }));
        }

        return [{ platform: current.value.platform, name: current.value.name }];
    },
);

const repurposeBody = computed((): string => {
    if (current.value.platform === Platform.Instagram) {
        return `PostSensei watches your Instagram for new Reels and sends each one to ${availableNames(REPURPOSE_FROM_INSTAGRAM)} or the other channels you pick, on its own or as a draft. A caption over a network's limit is fitted to it.`;
    }

    return `PostSensei watches your Instagram or Facebook for new Reels and sends each one to ${current.value.name} and the other channels you pick, on its own or as a draft. A caption over a network's limit is fitted to it.`;
});

const REPURPOSE_POINTS = [
    'Instagram or Facebook as the source',
    'Publish on its own, or create drafts to review',
    'Captions fitted to each network’s limits',
];

const featureTint = (index: number): string =>
    FEATURE_TINTS[index % FEATURE_TINTS.length];

const metricValue = (index: number): string =>
    SAMPLE_METRIC_VALUES[index % SAMPLE_METRIC_VALUES.length];

const metricChange = (index: number): string =>
    SAMPLE_METRIC_CHANGES[index % SAMPLE_METRIC_CHANGES.length];

const hasTimes = (times: string[]): boolean => filled(times);

const networkHref = (network: MarketingNetwork): string =>
    networkShow.url(network.slug);

const networkTestId = (network: MarketingNetwork): string =>
    `network-other-${network.slug}`;
</script>

<template>
    <div
        class="min-h-screen bg-background text-foreground antialiased"
        data-testid="network-page"
    >
        <Head :title="title">
            <meta name="description" :content="current.intro" />
        </Head>

        <LandingHeader />

        <main>
            <NetworkHero :network="current" />

            <section aria-label="Features" data-testid="network-features">
                <LandingFeature
                    v-for="(feature, index) in current.features"
                    :key="feature.heading"
                    :tint="featureTint(index)"
                >
                    <template #visual>
                        <NetworkPanel
                            :platform="current.platform"
                            :title="feature.panelTitle"
                            :rows="feature.panel"
                        />
                    </template>
                    <NetworkPoints
                        :heading="feature.heading"
                        :body="feature.body"
                        :points="feature.points"
                    />
                </LandingFeature>

                <LandingFeature
                    v-if="hasMetrics"
                    tint="bg-landing-sky"
                    data-testid="network-analytics"
                >
                    <template #visual>
                        <div
                            class="w-full max-w-md rounded-[1.25rem] border border-border bg-card p-5 shadow-lg"
                            aria-hidden="true"
                        >
                            <p
                                class="flex items-center gap-2 text-sm font-bold"
                            >
                                <PlatformBrandIcon
                                    :platform="current.platform"
                                    colored
                                    class="size-5"
                                />
                                Last 30 days
                            </p>
                            <div class="mt-4 grid grid-cols-2 gap-2">
                                <div
                                    v-for="(metric, index) in metrics"
                                    :key="metric"
                                    class="rounded-xl border border-border p-3"
                                >
                                    <p class="text-xs text-muted-foreground">
                                        {{ metric }}
                                    </p>
                                    <p class="mt-1 text-lg font-bold">
                                        {{ metricValue(index) }}
                                    </p>
                                    <p
                                        class="text-xs font-semibold text-primary-text"
                                    >
                                        {{ metricChange(index) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </template>
                    <NetworkPoints
                        :heading="analyticsHeading"
                        :body="analyticsBody"
                        :points="analyticsPoints"
                    />
                </LandingFeature>

                <LandingFeature tint="bg-landing-lime">
                    <template #visual>
                        <div
                            class="w-full max-w-md rounded-[1.25rem] border border-border bg-card p-5 shadow-lg"
                            aria-hidden="true"
                        >
                            <p class="text-sm font-bold">Posting times</p>
                            <ul class="mt-4 space-y-2">
                                <li
                                    v-for="row in SAMPLE_QUEUE"
                                    :key="row.day"
                                    class="flex items-center gap-3 text-sm"
                                >
                                    <span class="w-10 shrink-0 font-semibold">{{
                                        row.day
                                    }}</span>
                                    <span
                                        v-if="hasTimes(row.times)"
                                        class="flex flex-wrap gap-1.5"
                                    >
                                        <span
                                            v-for="time in row.times"
                                            :key="time"
                                            class="rounded-lg border border-border px-2 py-1 text-xs font-medium"
                                            >{{ time }}</span
                                        >
                                    </span>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground"
                                        >No posts</span
                                    >
                                </li>
                            </ul>
                            <p
                                class="mt-5 rounded-xl bg-primary-subtle px-3 py-2 text-xs font-semibold text-primary-text"
                            >
                                3 of 5 posts sent this week
                            </p>
                        </div>
                    </template>
                    <NetworkPoints
                        :heading="queueHeading"
                        :body="queueBody"
                        :points="QUEUE_POINTS"
                    />
                </LandingFeature>

                <LandingFeature
                    v-if="current.repurpose"
                    tint="bg-landing-sand"
                    data-testid="network-repurpose"
                >
                    <template #visual>
                        <div
                            class="w-full max-w-sm rounded-[1.25rem] border border-border bg-card p-5 shadow-lg"
                            aria-hidden="true"
                        >
                            <p
                                class="flex items-center gap-2 text-sm font-bold"
                            >
                                <IconRepeat class="size-5" />
                                Repurpose
                                <span
                                    class="ml-auto rounded-full bg-primary-subtle px-2.5 py-0.5 text-xs font-semibold text-primary-text"
                                    >Active</span
                                >
                            </p>
                            <p class="mt-4 text-xs text-muted-foreground">
                                Watch for new Reels on
                            </p>
                            <div class="mt-2 flex gap-2">
                                <span
                                    v-for="source in REPURPOSE_SOURCES"
                                    :key="source"
                                    class="flex size-10 items-center justify-center rounded-xl border border-border"
                                >
                                    <PlatformBrandIcon
                                        :platform="source"
                                        colored
                                        class="size-5"
                                    />
                                </span>
                            </div>
                            <IconArrowDown
                                class="mx-auto my-3 size-5 text-muted-foreground"
                            />
                            <p class="text-xs text-muted-foreground">
                                Send each one to
                            </p>
                            <ul class="mt-2 space-y-2">
                                <li
                                    v-for="destination in repurposeDestinations"
                                    :key="destination.platform"
                                    class="flex items-center gap-2 rounded-xl border border-border px-3 py-2.5 text-sm font-medium"
                                >
                                    <PlatformBrandIcon
                                        :platform="destination.platform"
                                        colored
                                        class="size-5"
                                    />
                                    {{ destination.name }}
                                    <span
                                        class="ml-auto text-xs text-muted-foreground"
                                        >Publish on its own</span
                                    >
                                </li>
                            </ul>
                        </div>
                    </template>
                    <NetworkPoints
                        :heading="repurposeHeading"
                        :body="repurposeBody"
                        :points="REPURPOSE_POINTS"
                    />
                </LandingFeature>
            </section>

            <NetworkAiBand :network="current" />

            <LandingFaq :entries="current.faq" />

            <section
                class="border-t border-border"
                aria-labelledby="network-others-title"
            >
                <div class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:py-24">
                    <div class="flex flex-wrap items-end justify-between gap-6">
                        <div>
                            <LandingEyebrow label="More networks" />
                            <h2
                                id="network-others-title"
                                class="mt-5 max-w-2xl text-[clamp(1.8rem,3.2vw,2.6rem)] leading-[1.04] font-semibold tracking-[-0.035em]"
                            >
                                Every other network, on the same calendar
                            </h2>
                        </div>
                        <Link
                            :href="networksIndex()"
                            class="group inline-flex items-center gap-1.5 rounded-sm text-sm font-medium text-primary-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                            data-testid="network-all-networks"
                        >
                            See every network
                            <IconArrowUpRight
                                class="size-4 transition-transform group-hover:rotate-45"
                                aria-hidden="true"
                            />
                        </Link>
                    </div>
                    <ul
                        class="mt-10 grid border-t border-l border-border sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <li
                            v-for="network in others"
                            :key="network.slug"
                            class="border-r border-b border-border"
                        >
                            <Link
                                :href="networkHref(network)"
                                class="group relative flex h-full items-center gap-3 p-5 transition-colors hover:bg-card focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
                                :data-testid="networkTestId(network)"
                            >
                                <span
                                    class="absolute inset-x-0 bottom-0 h-0.5 origin-left scale-x-0 bg-primary transition-transform duration-300 group-hover:scale-x-100"
                                    aria-hidden="true"
                                />
                                <NetworkTile
                                    :platform="network.platform"
                                    class="size-10 transition-transform duration-300 group-hover:-rotate-6"
                                />
                                <span class="min-w-0">
                                    <span
                                        class="flex items-center gap-2 font-semibold"
                                        >{{ network.name }}
                                        <ComingSoonPill
                                            v-if="networkIsComingSoon(network)"
                                    /></span>
                                    <span
                                        class="block text-sm text-muted-foreground"
                                        >{{ network.tagline }}</span
                                    >
                                </span>
                            </Link>
                        </li>
                    </ul>
                </div>
            </section>
        </main>

        <LandingFooter
            :source-code-url="sourceCodeUrl"
            :docs-url="docsUrl"
            :privacy-url="privacyUrl"
            :terms-url="termsUrl"
        />
    </div>
</template>
