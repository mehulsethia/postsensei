<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { IconChevronsRight } from '@tabler/icons-vue';

import AppLogo from '@/components/AppLogo.vue';
import LandingAgentsMenu from '@/components/landing/LandingAgentsMenu.vue';
import LandingNetworksMenu from '@/components/landing/LandingNetworksMenu.vue';
import { Button } from '@/components/ui/button';
import { LANDING_SECTIONS, signupHref } from '@/lib/landing';
import { login, pricing } from '@/routes';
import { home } from '@/routes/app';

/** The marketing pages' floating top bar: the logo, the sections, the networks, the AI agents, pricing and the way in. */

/** A section of the landing page, reached from any page that shows this header. */
const sectionHref = (id: string): string => `${home.url()}#${id}`;
</script>

<template>
    <header
        class="pointer-events-none fixed inset-x-0 top-3 z-50 px-3 sm:top-4"
        data-testid="landing-header"
    >
        <div
            class="pointer-events-auto mx-auto flex h-14 max-w-6xl items-center gap-6 rounded-full border border-border/80 bg-card/85 pr-2 pl-5 shadow-[0_10px_30px_-12px_rgb(22_22_22/0.25)] backdrop-blur-md"
        >
            <Link
                :href="home()"
                class="rounded-md text-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
            >
                <AppLogo />
            </Link>

            <nav
                class="hidden flex-1 items-center justify-center gap-5 text-sm text-muted-foreground lg:flex"
                aria-label="Sections"
            >
                <a
                    v-for="section in LANDING_SECTIONS"
                    :key="section.id"
                    :href="sectionHref(section.id)"
                    class="hidden rounded-sm whitespace-nowrap transition-colors hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring xl:inline"
                    >{{ section.label }}</a
                >
                <LandingNetworksMenu />
                <LandingAgentsMenu />
                <Link
                    :href="pricing()"
                    class="rounded-sm whitespace-nowrap transition-colors hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                    data-testid="landing-pricing-link"
                    >Pricing</Link
                >
            </nav>

            <div class="ml-auto flex items-center gap-1.5">
                <Button as-child variant="ghost" class="hidden sm:inline-flex">
                    <Link :href="login()" data-testid="landing-login"
                        >Log in</Link
                    >
                </Button>
                <Button as-child>
                    <a
                        :href="signupHref()"
                        data-testid="landing-get-started-header"
                        >Start for $0
                        <IconChevronsRight class="size-4" aria-hidden="true"
                    /></a>
                </Button>
            </div>
        </div>
    </header>
</template>
