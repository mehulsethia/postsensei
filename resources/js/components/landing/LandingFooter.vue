<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { IconArrowRight } from '@tabler/icons-vue';

import AppLogo from '@/components/AppLogo.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { Button } from '@/components/ui/button';
import dayjs from '@/dayjs';
import { filled } from '@/lib/helpers';
import { LANDING_AGENTS, LANDING_SECTIONS, NETWORKS } from '@/lib/landing';
import { login, pricing, register } from '@/routes';
import { home } from '@/routes/app';

/** The closing call to action, the footer links and the wordmark the page ends on. */
const props = defineProps<{
    sourceCodeUrl: string;
    docsUrl: string;
    privacyUrl: string;
    termsUrl: string;
}>();

const CTA_NETWORKS = NETWORKS.slice(0, 6);

const year = dayjs().year();

const hasPrivacy = filled(props.privacyUrl);
const hasTerms = filled(props.termsUrl);

/** A section of the landing page, reached from any page that shows this footer. */
const sectionHref = (id: string): string => `${home.url()}#${id}`;
</script>

<template>
    <footer class="px-3 pb-3 sm:px-4 sm:pb-4">
        <div
            class="relative overflow-hidden rounded-[2rem] bg-primary px-6 py-20 text-center text-primary-strong sm:rounded-[2.5rem] lg:py-28"
        >
            <div class="flex justify-center -space-x-2.5" aria-hidden="true">
                <span
                    v-for="agent in LANDING_AGENTS"
                    :key="agent.name"
                    class="flex size-14 items-center justify-center rounded-2xl border-2 border-primary bg-card shadow-md"
                >
                    <component :is="agent.logo" class="size-7" />
                </span>
                <span
                    v-for="network in CTA_NETWORKS"
                    :key="network"
                    class="flex size-14 items-center justify-center rounded-2xl border-2 border-primary bg-card shadow-md"
                >
                    <PlatformBrandIcon
                        :platform="network"
                        colored
                        class="size-7"
                    />
                </span>
            </div>
            <h2
                class="mx-auto mt-10 max-w-3xl text-[clamp(2.6rem,6vw,5rem)] leading-[0.98] font-bold tracking-[-0.045em]"
            >
                Stop posting to six apps by hand
            </h2>
            <p class="mx-auto mt-6 max-w-xl text-lg leading-relaxed">
                Fill your Brand Brain once, connect your AI, and plan your next
                month of posts in one conversation, in your voice.
            </p>
            <div class="mt-10 flex flex-wrap justify-center gap-3">
                <Button
                    as-child
                    size="lg"
                    class="bg-primary-strong text-primary-strong-foreground hover:bg-primary-strong/90"
                >
                    <Link
                        :href="register()"
                        data-testid="landing-get-started-footer"
                    >
                        Get started
                        <IconArrowRight class="size-4" />
                    </Link>
                </Button>
            </div>
        </div>

        <div class="mx-auto max-w-6xl px-3 pt-16">
            <div
                class="grid gap-10 text-sm sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr]"
            >
                <div>
                    <AppLogo class="text-xl" />
                    <p class="mt-3 max-w-xs text-muted-foreground">
                        Write, plan and publish as yourself, with the AI you
                        already use.
                    </p>
                </div>

                <nav aria-label="Product">
                    <p class="font-semibold">Product</p>
                    <ul class="mt-3 space-y-2 text-muted-foreground">
                        <li
                            v-for="section in LANDING_SECTIONS"
                            :key="section.id"
                        >
                            <a
                                :href="sectionHref(section.id)"
                                class="hover:text-foreground"
                                >{{ section.label }}</a
                            >
                        </li>
                        <li>
                            <Link
                                :href="pricing()"
                                class="hover:text-foreground"
                                >Pricing</Link
                            >
                        </li>
                    </ul>
                </nav>

                <nav aria-label="Resources">
                    <p class="font-semibold">Resources</p>
                    <ul class="mt-3 space-y-2 text-muted-foreground">
                        <li>
                            <a :href="docsUrl" class="hover:text-foreground"
                                >Documentation</a
                            >
                        </li>
                        <li>
                            <a
                                :href="sourceCodeUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="hover:text-foreground"
                                data-testid="landing-source-footer"
                                >Source code</a
                            >
                        </li>
                        <li v-if="hasPrivacy">
                            <a :href="privacyUrl" class="hover:text-foreground"
                                >Privacy</a
                            >
                        </li>
                        <li v-if="hasTerms">
                            <a :href="termsUrl" class="hover:text-foreground"
                                >Terms</a
                            >
                        </li>
                    </ul>
                </nav>

                <nav aria-label="Account">
                    <p class="font-semibold">Account</p>
                    <ul class="mt-3 space-y-2 text-muted-foreground">
                        <li>
                            <Link :href="login()" class="hover:text-foreground"
                                >Log in</Link
                            >
                        </li>
                        <li>
                            <Link
                                :href="register()"
                                class="hover:text-foreground"
                                >Sign up</Link
                            >
                        </li>
                    </ul>
                </nav>
            </div>

            <p class="mt-14 text-xs text-muted-foreground">
                © {{ year }} PostSensei. Open source under AGPL-3.0.
            </p>
        </div>

        <p
            class="pointer-events-none mt-6 overflow-hidden text-center text-[clamp(4rem,19vw,17rem)] leading-[0.78] font-bold tracking-[-0.06em] text-landing-lime select-none"
            aria-hidden="true"
        >
            postsensei
        </p>
    </footer>
</template>
