<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { IconArrowRight, IconCheck } from '@tabler/icons-vue';
import { ref } from 'vue';

import LandingFaq from '@/components/landing/LandingFaq.vue';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingHeader from '@/components/landing/LandingHeader.vue';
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
        return 'bg-foreground text-background';
    }

    return 'text-muted-foreground hover:text-foreground';
};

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
        return 'bg-foreground text-background';
    }

    return 'bg-card';
};

const planMutedClass = (plan: PricingPlan): string => {
    if (plan.slug === 'workspaces') {
        return 'text-background/70';
    }

    return 'text-muted-foreground';
};

const planButtonVariant = (plan: PricingPlan): 'default' | 'outline' => {
    if (plan.slug === 'workspaces') {
        return 'default';
    }

    return 'outline';
};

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
            <section class="px-3 pt-3 sm:px-4 sm:pt-4">
                <div
                    class="rounded-[2rem] bg-gradient-to-b from-landing-lime via-landing-lime/50 to-background px-5 pt-32 pb-16 text-center sm:rounded-[2.5rem] sm:pt-40"
                >
                    <h1
                        class="mx-auto max-w-3xl text-[clamp(2.4rem,6vw,4.6rem)] leading-[0.98] font-bold tracking-[-0.045em] text-balance"
                    >
                        Two plans. Every feature in both.
                    </h1>
                    <p
                        class="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-muted-foreground"
                    >
                        Unlimited social accounts, posts and team members on
                        either plan. Pick by how many brands you run.
                    </p>

                    <div
                        class="mt-9 inline-flex items-center gap-1 rounded-full border border-border bg-card p-1"
                        role="group"
                        aria-label="Billing period"
                    >
                        <button
                            v-for="option in INTERVALS"
                            :key="option.value"
                            type="button"
                            class="rounded-full px-5 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                            :class="intervalClass(option.value)"
                            :aria-pressed="isChosen(option.value)"
                            :data-testid="intervalTestId(option.value)"
                            @click="chooseInterval(option.value)"
                        >
                            {{ option.label }}
                        </button>
                    </div>
                    <p class="mt-3 text-sm text-primary-text">
                        Yearly: 2 months free
                    </p>

                    <div
                        class="mx-auto mt-12 grid max-w-4xl gap-5 text-left md:grid-cols-2"
                    >
                        <article
                            v-for="plan in PRICING_PLANS"
                            :key="plan.slug"
                            class="flex flex-col rounded-3xl border border-border p-8 shadow-[0_20px_50px_-30px_rgb(22_22_22/0.45)]"
                            :class="planCardClass(plan)"
                            :data-testid="planTestId(plan)"
                        >
                            <h2 class="text-2xl font-bold tracking-[-0.03em]">
                                {{ plan.name }}
                            </h2>
                            <p
                                class="mt-2 text-sm"
                                :class="planMutedClass(plan)"
                            >
                                {{ plan.tagline }}
                            </p>

                            <p class="mt-8 flex items-baseline gap-1.5">
                                <span
                                    class="text-5xl font-bold tracking-[-0.04em]"
                                    :data-testid="priceTestId(plan)"
                                    >{{ price(plan) }}</span
                                >
                                <span :class="planMutedClass(plan)"
                                    >/month</span
                                >
                            </p>
                            <p
                                class="mt-1 text-sm"
                                :class="planMutedClass(plan)"
                            >
                                {{ billingNote(plan) }}
                            </p>

                            <Button
                                as-child
                                size="lg"
                                class="mt-8 w-full"
                                :variant="planButtonVariant(plan)"
                            >
                                <a :href="signupHref()">
                                    Start for $0
                                    <IconArrowRight class="size-4" />
                                </a>
                            </Button>

                            <ul class="mt-8 space-y-3 text-sm">
                                <li
                                    class="flex items-start gap-2.5 font-semibold"
                                >
                                    <IconCheck
                                        class="mt-0.5 size-4 shrink-0 text-primary"
                                        aria-hidden="true"
                                    />
                                    {{ plan.workspaces }}
                                </li>
                                <li
                                    v-for="highlight in PLAN_HIGHLIGHTS"
                                    :key="highlight"
                                    class="flex items-start gap-2.5"
                                >
                                    <IconCheck
                                        class="mt-0.5 size-4 shrink-0 text-primary"
                                        aria-hidden="true"
                                    />
                                    {{ highlight }}
                                </li>
                            </ul>
                        </article>
                    </div>
                </div>
            </section>

            <section
                class="mx-auto max-w-6xl px-6 py-24"
                aria-labelledby="pricing-included-title"
            >
                <h2
                    id="pricing-included-title"
                    class="max-w-2xl text-[clamp(2rem,4vw,3rem)] leading-[1] font-bold tracking-[-0.04em]"
                >
                    Everything included, in every plan.
                </h2>
                <p class="mt-4 max-w-2xl text-muted-foreground">
                    No feature tiers and no add-ons. Every workspace starts with
                    all of it.
                </p>

                <div class="mt-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="group in PRICING_FEATURE_GROUPS"
                        :key="group.title"
                    >
                        <h3 class="font-semibold">{{ group.title }}</h3>
                        <ul
                            class="mt-4 space-y-2.5 text-sm text-muted-foreground"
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
