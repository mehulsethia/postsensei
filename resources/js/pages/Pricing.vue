<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { IconArrowUpRight, IconCheck } from '@tabler/icons-vue';
import { computed, ref } from 'vue';

import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import LandingFaq from '@/components/landing/LandingFaq.vue';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingHeader from '@/components/landing/LandingHeader.vue';
import LandingPageHero from '@/components/landing/LandingPageHero.vue';
import { Button } from '@/components/ui/button';
import { signupHref } from '@/lib/landing';
import {
    PLAN_HIGHLIGHTS,
    PRICING_FAQ,
    PRICING_FEATURE_GROUPS,
    PRICING_PLANS,
    type PricingInterval,
    type PricingPlan,
} from '@/lib/pricing';

/** The plans of the hosted service at `/pricing` (English only, DECISIONS.md 017). */
defineProps<{
    sourceCodeUrl: string;
    docsUrl: string;
    privacyUrl: string;
    termsUrl: string;
}>();

const INTERVALS: { value: PricingInterval; label: string }[] = [
    { value: 'monthly', label: 'Monthly' },
    { value: 'yearly', label: 'Yearly' },
];

const interval = ref<PricingInterval>('monthly');

const chooseInterval = (value: PricingInterval): void => {
    interval.value = value;
};

const isChosen = (value: PricingInterval): boolean => interval.value === value;

const intervalClass = (value: PricingInterval): string => {
    if (isChosen(value)) {
        return 'text-primary-strong-foreground';
    }

    return 'text-muted-foreground hover:text-foreground';
};

/** The ink pill behind the chosen billing period slides to it. */
const thumbStyle = computed((): Record<string, string> => {
    if (interval.value === 'yearly') {
        return { transform: 'translateX(100%)' };
    }

    return { transform: 'translateX(0)' };
});

const price = (plan: PricingPlan): string => {
    if (interval.value === 'yearly') {
        return plan.yearlyPerMonth;
    }

    return plan.monthly;
};

const billingNote = (plan: PricingPlan): string => {
    if (interval.value === 'yearly') {
        return `${plan.yearly} billed yearly`;
    }

    return '7 days free, then billed monthly';
};

const planCardClass = (plan: PricingPlan): string => {
    if (plan.slug === 'workspaces') {
        return 'bg-primary-strong text-white';
    }

    return 'bg-card';
};

const planMutedClass = (plan: PricingPlan): string => {
    if (plan.slug === 'workspaces') {
        return 'text-white/65';
    }

    return 'text-muted-foreground';
};

const planButtonClass = (plan: PricingPlan): string => {
    if (plan.slug === 'workspaces') {
        return 'bg-primary text-primary-foreground hover:bg-primary/85';
    }

    return 'bg-primary-strong text-primary-strong-foreground hover:bg-primary hover:text-primary-foreground';
};

const planBadgeClass = (plan: PricingPlan): string => {
    if (plan.slug === 'workspaces') {
        return 'border-primary/50 text-primary';
    }

    return 'border-border-strong text-primary-text';
};

const planRuleClass = (plan: PricingPlan): string => {
    if (plan.slug === 'workspaces') {
        return 'border-white/15';
    }

    return 'border-border';
};

/** "01", "02": the mono counter on each plan and feature group. */
const planNumber = (index: number): string =>
    String(index + 1).padStart(2, '0');

const planTestId = (plan: PricingPlan): string => `pricing-plan-${plan.slug}`;

const priceTestId = (plan: PricingPlan): string => `pricing-price-${plan.slug}`;

const intervalTestId = (value: PricingInterval): string =>
    `pricing-interval-${value}`;
</script>

<template>
    <div
        class="min-h-screen bg-background text-foreground antialiased"
        data-testid="pricing-page"
    >
        <Head title="Pricing">
            <meta
                name="description"
                content="Two plans, every feature in both: Socials for one brand, Workspaces for many. Unlimited accounts, posts and team members."
            />
        </Head>

        <LandingHeader />

        <main>
            <LandingPageHero
                title="Two plans. Every feature in both."
                description="Unlimited social accounts, posts and team members on either plan. Pick by how many brands you run."
            >
                <template #eyebrow>
                    <LandingEyebrow label="Pricing" />
                </template>

                <div class="mt-10 flex flex-wrap items-center gap-4">
                    <div
                        class="relative inline-grid grid-cols-2 rounded-full border border-border-strong bg-card p-1"
                        role="group"
                        aria-label="Billing period"
                    >
                        <span
                            class="absolute inset-y-1 left-1 w-[calc(50%-0.25rem)] rounded-full bg-primary-strong transition-transform duration-300 ease-out"
                            :style="thumbStyle"
                            aria-hidden="true"
                        />
                        <button
                            v-for="option in INTERVALS"
                            :key="option.value"
                            type="button"
                            class="relative rounded-full px-6 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                            :class="intervalClass(option.value)"
                            :aria-pressed="isChosen(option.value)"
                            :data-testid="intervalTestId(option.value)"
                            @click="chooseInterval(option.value)"
                        >
                            {{ option.label }}
                        </button>
                    </div>
                    <p
                        class="inline-flex items-center gap-2 font-mono text-xs tracking-[0.12em] text-primary-text uppercase"
                    >
                        <span
                            class="size-1.5 rounded-full bg-primary"
                            aria-hidden="true"
                        />
                        Yearly: 2 months free
                    </p>
                </div>
            </LandingPageHero>

            <section
                class="mx-auto max-w-7xl px-5 py-16 sm:px-8 lg:py-24"
                aria-label="Plans"
            >
                <div
                    class="grid overflow-hidden rounded-[1.75rem] border border-border-strong md:grid-cols-2"
                >
                    <article
                        v-for="(plan, index) in PRICING_PLANS"
                        :key="plan.slug"
                        class="group relative flex flex-col p-8 sm:p-10 lg:p-12"
                        :class="planCardClass(plan)"
                        :data-testid="planTestId(plan)"
                    >
                        <div class="flex items-center justify-between gap-4">
                            <span
                                class="font-mono text-xs tracking-[0.14em] uppercase"
                                :class="planMutedClass(plan)"
                                >{{ planNumber(index) }}</span
                            >
                            <span
                                class="rounded-full border px-3 py-1 font-mono text-[11px] tracking-[0.12em] uppercase"
                                :class="planBadgeClass(plan)"
                                >{{ plan.workspaces }}</span
                            >
                        </div>

                        <h2
                            class="mt-10 text-[clamp(2rem,3.2vw,2.8rem)] leading-none font-semibold tracking-[-0.035em]"
                        >
                            {{ plan.name }}
                        </h2>
                        <p
                            class="mt-3 max-w-sm text-sm leading-relaxed"
                            :class="planMutedClass(plan)"
                        >
                            {{ plan.tagline }}
                        </p>

                        <p class="mt-10 flex items-baseline gap-2">
                            <span
                                class="text-[clamp(3.2rem,5vw,4.4rem)] leading-none font-semibold tracking-[-0.05em] tabular-nums"
                                :data-testid="priceTestId(plan)"
                                >{{ price(plan) }}</span
                            >
                            <span :class="planMutedClass(plan)">/month</span>
                        </p>
                        <p class="mt-2 text-sm" :class="planMutedClass(plan)">
                            {{ billingNote(plan) }}
                        </p>

                        <Button
                            as-child
                            size="lg"
                            class="group/cta mt-10 w-full"
                            :class="planButtonClass(plan)"
                        >
                            <a :href="signupHref()">
                                Start for $0
                                <IconArrowUpRight
                                    class="size-4 transition-transform group-hover/cta:rotate-45"
                                    aria-hidden="true"
                                />
                            </a>
                        </Button>

                        <ul
                            class="mt-10 space-y-3 border-t pt-8 text-sm"
                            :class="planRuleClass(plan)"
                        >
                            <li
                                v-for="highlight in PLAN_HIGHLIGHTS"
                                :key="highlight"
                                class="flex items-start gap-3"
                            >
                                <span
                                    class="mt-[0.45rem] size-1.5 shrink-0 rounded-[1px] bg-primary"
                                    aria-hidden="true"
                                />
                                {{ highlight }}
                            </li>
                        </ul>
                    </article>
                </div>
            </section>

            <section
                class="border-t border-border"
                aria-labelledby="pricing-included-title"
            >
                <div class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:py-28">
                    <div
                        class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:items-end"
                    >
                        <div>
                            <LandingEyebrow label="Everything included" />
                            <h2
                                id="pricing-included-title"
                                class="mt-5 max-w-xl text-[clamp(2rem,3.6vw,3rem)] leading-[1.02] font-semibold tracking-[-0.035em]"
                            >
                                Everything included, in every plan.
                            </h2>
                        </div>
                        <p
                            class="max-w-md text-lg text-muted-foreground lg:justify-self-end"
                        >
                            No feature tiers and no add-ons. Every workspace
                            starts with all of it.
                        </p>
                    </div>

                    <div
                        class="mt-14 grid border-t border-l border-border sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <div
                            v-for="(group, index) in PRICING_FEATURE_GROUPS"
                            :key="group.title"
                            class="border-r border-b border-border p-6 sm:p-8"
                        >
                            <p
                                class="font-mono text-xs tracking-[0.14em] text-muted-foreground"
                            >
                                {{ planNumber(index) }}
                            </p>
                            <h3
                                class="mt-3 text-lg font-semibold tracking-[-0.02em]"
                            >
                                {{ group.title }}
                            </h3>
                            <ul
                                class="mt-5 space-y-2.5 text-sm text-muted-foreground"
                            >
                                <li
                                    v-for="feature in group.features"
                                    :key="feature"
                                    class="flex items-start gap-2"
                                >
                                    <IconCheck
                                        class="mt-0.5 size-4 shrink-0 text-primary-text"
                                        aria-hidden="true"
                                    />
                                    {{ feature }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            <LandingFaq :entries="PRICING_FAQ" />
        </main>

        <LandingFooter
            :source-code-url="sourceCodeUrl"
            :docs-url="docsUrl"
            :privacy-url="privacyUrl"
            :terms-url="termsUrl"
        />
    </div>
</template>
