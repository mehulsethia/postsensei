<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { IconArrowUpRight } from '@tabler/icons-vue';
import { useWindowScroll } from '@vueuse/core';
import { computed } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import LandingAgentsMenu from '@/components/landing/LandingAgentsMenu.vue';
import LandingNetworksMenu from '@/components/landing/LandingNetworksMenu.vue';
import { Button } from '@/components/ui/button';
import { LANDING_SECTIONS, signupHref } from '@/lib/landing';
import { login, pricing } from '@/routes';
import { home } from '@/routes/app';

/**
 * The marketing pages' top bar: full width and see-through over the page's first screen, then
 * a solid bar with a hairline once the visitor scrolls. The logo, the sections, the networks,
 * the AI agents, pricing and the way in.
 */
const SCROLLED_AFTER_PX = 12;

const { y } = useWindowScroll();

const scrolled = computed((): boolean => y.value > SCROLLED_AFTER_PX);

const barClass = computed((): string => {
    if (scrolled.value) {
        return 'border-border bg-background/90 backdrop-blur-md';
    }

    return 'border-transparent bg-transparent';
});

/** A section of the landing page, reached from any page that shows this header. */
const sectionHref = (id: string): string => `${home.url()}#${id}`;
</script>

<template>
    <header
        class="fixed inset-x-0 top-0 z-50 border-b transition-[background-color,border-color] duration-300"
        :class="barClass"
        data-testid="landing-header"
    >
        <div
            class="mx-auto flex h-16 max-w-7xl items-center gap-8 px-5 sm:px-8"
        >
            <Link
                :href="home()"
                class="rounded-md text-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
            >
                <AppLogo />
            </Link>

            <nav
                class="hidden flex-1 items-center justify-center gap-1 text-sm text-muted-foreground lg:flex"
                aria-label="Sections"
            >
                <a
                    v-for="section in LANDING_SECTIONS"
                    :key="section.id"
                    :href="sectionHref(section.id)"
                    class="landing-nav-link hidden rounded-sm px-2 py-1 whitespace-nowrap transition-colors hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring xl:inline"
                    >{{ section.label }}</a
                >
                <span
                    class="mx-2 hidden h-4 w-px bg-border-strong xl:block"
                    aria-hidden="true"
                />
                <LandingNetworksMenu />
                <LandingAgentsMenu />
                <Link
                    :href="pricing()"
                    class="landing-nav-link rounded-sm px-2 py-1 whitespace-nowrap transition-colors hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                    data-testid="landing-pricing-link"
                    >Pricing</Link
                >
            </nav>

            <div class="ml-auto flex items-center gap-4">
                <Link
                    :href="login()"
                    class="hidden rounded-sm text-sm font-medium transition-colors hover:text-primary-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring sm:inline"
                    data-testid="landing-login"
                    >Log in</Link
                >
                <Button
                    as-child
                    class="group bg-primary-strong text-primary-strong-foreground hover:bg-primary hover:text-primary-foreground"
                >
                    <a
                        :href="signupHref()"
                        data-testid="landing-get-started-header"
                        >Start for $0
                        <IconArrowUpRight
                            class="size-4 transition-transform group-hover:rotate-45"
                            aria-hidden="true"
                    /></a>
                </Button>
            </div>
        </div>
    </header>
</template>

<style scoped>
/* A lime underline grows under a section link on hover, instead of a pill behind it. */
.landing-nav-link {
    background-image: linear-gradient(var(--primary), var(--primary));
    background-position: 0 100%;
    background-repeat: no-repeat;
    background-size: 0% 2px;
    transition:
        background-size 250ms ease,
        color 150ms ease;
}

.landing-nav-link:hover {
    background-size: 100% 2px;
}
</style>
