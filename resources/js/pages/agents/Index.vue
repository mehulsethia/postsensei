<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowRight, IconSearch } from '@tabler/icons-vue';
import { computed, ref } from 'vue';

import AgentLogoTile from '@/components/landing/agents/AgentLogoTile.vue';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingHeader from '@/components/landing/LandingHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { MARKETING_AGENTS, type MarketingAgent } from '@/lib/agents';
import { filled } from '@/lib/helpers';
import { mcpAppLogos, mcpClients } from '@/lib/mcpClients';
import { filterBySearch } from '@/lib/search';
import { show as agentShow } from '@/routes/agents';

/** Every AI agent that runs PostSensei over MCP, at `/agents` (English only, DECISIONS.md 017). */
const props = defineProps<{
    sourceCodeUrl: string;
    docsUrl: string;
    privacyUrl: string;
    termsUrl: string;
}>();

const CHAT_APPS = [
    ...mcpClients.map((client) => ({
        id: client.id,
        logo: client.logo,
        logoClass: '',
    })),
    ...mcpAppLogos.slice(0, 6).map((app) => ({
        id: app.id,
        logo: app.logo,
        logoClass: app.logoClass ?? '',
    })),
];

const search = ref('');

const agents = computed((): MarketingAgent[] =>
    filterBySearch(MARKETING_AGENTS, search.value, (agent) => [
        agent.name,
        agent.tagline,
    ]),
);

const hasResults = computed((): boolean => filled(agents.value));

const aiDocsUrl = computed(
    (): string => `${props.docsUrl.replace(/\/+$/, '')}/ai/introduction`,
);

const agentHref = (agent: MarketingAgent): string => agentShow.url(agent.slug);

const agentTestId = (agent: MarketingAgent): string =>
    `agents-card-${agent.slug}`;

const clearSearch = (): void => {
    search.value = '';
};
</script>

<template>
    <div
        class="min-h-screen bg-background text-foreground antialiased"
        data-testid="agents-page"
    >
        <Head title="AI agents that run your social media">
            <meta
                name="description"
                content="Pick the AI agent you already use. Each one connects to PostSensei over MCP to plan, write, schedule and report on every network, in your voice."
            />
        </Head>

        <LandingHeader />

        <main>
            <section class="px-3 pt-3 sm:px-4 sm:pt-4">
                <div
                    class="rounded-[2rem] bg-gradient-to-b from-landing-lime via-landing-lime/60 to-background px-5 pt-32 pb-16 text-center sm:rounded-[2.5rem] sm:pt-40"
                >
                    <h1
                        class="mx-auto max-w-4xl text-[clamp(2.6rem,6.4vw,5rem)] leading-[0.98] font-bold tracking-[-0.045em] text-balance"
                    >
                        AI agents that run your social media
                    </h1>
                    <p
                        class="mx-auto mt-7 max-w-2xl text-lg leading-relaxed text-muted-foreground sm:text-xl"
                    >
                        Pick the AI agent you already use. Each one connects to
                        PostSensei over MCP to plan, write, schedule and report
                        on every network, in your voice.
                    </p>
                    <div class="relative mx-auto mt-10 max-w-md">
                        <IconSearch
                            class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <Input
                            v-model="search"
                            type="search"
                            placeholder="Search agents"
                            aria-label="Search agents"
                            class="h-11 rounded-full bg-card pl-10"
                            data-testid="agents-search"
                        />
                    </div>
                </div>
            </section>

            <section
                class="mx-auto max-w-6xl px-6 py-12"
                aria-label="AI agents"
            >
                <ul
                    v-if="hasResults"
                    class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <li v-for="agent in agents" :key="agent.slug">
                        <Link
                            :href="agentHref(agent)"
                            class="group flex h-full flex-col rounded-[1.5rem] border border-border bg-card p-6 transition-colors hover:border-border-strong"
                            :data-testid="agentTestId(agent)"
                        >
                            <AgentLogoTile :agent="agent" class="size-12" />
                            <span class="mt-5 text-lg font-semibold">{{
                                agent.name
                            }}</span>
                            <span class="mt-1 text-muted-foreground">{{
                                agent.tagline
                            }}</span>
                            <span
                                class="mt-6 flex items-center gap-1.5 text-sm font-medium text-primary-text"
                            >
                                Connect to PostSensei
                                <IconArrowRight
                                    class="size-4 transition-transform group-hover:translate-x-0.5"
                                />
                            </span>
                        </Link>
                    </li>
                </ul>
                <div
                    v-else
                    class="rounded-[1.5rem] border border-dashed border-border px-6 py-16 text-center"
                    data-testid="agents-empty"
                >
                    <p class="font-semibold">No agents match your search</p>
                    <p class="mt-2 text-muted-foreground">
                        Try another word, or clear the search to see every
                        agent.
                    </p>
                    <Button
                        variant="outline"
                        class="mt-6"
                        data-testid="agents-clear-search"
                        @click="clearSearch"
                        >Clear search</Button
                    >
                </div>
            </section>

            <section
                class="mx-auto max-w-6xl px-6 pb-24"
                aria-labelledby="agents-chat-apps-title"
            >
                <div
                    class="grid gap-10 rounded-[2rem] bg-muted px-6 py-12 sm:px-10 lg:grid-cols-2 lg:items-center"
                >
                    <div>
                        <h2
                            id="agents-chat-apps-title"
                            class="text-[clamp(1.8rem,3.4vw,2.6rem)] leading-[1] font-bold tracking-[-0.04em]"
                        >
                            Or use the AI you already chat with
                        </h2>
                        <p
                            class="mt-4 text-lg leading-relaxed text-muted-foreground"
                        >
                            Claude, ChatGPT and any app that speaks MCP connect
                            the same way: one URL, then sign in.
                        </p>
                        <a
                            :href="aiDocsUrl"
                            class="mt-6 inline-flex items-center gap-1.5 text-sm font-medium text-primary-text hover:underline"
                            data-testid="agents-ai-docs"
                        >
                            How to connect your AI
                            <IconArrowRight class="size-4" />
                        </a>
                    </div>
                    <ul class="flex flex-wrap gap-2.5">
                        <li
                            v-for="app in CHAT_APPS"
                            :key="app.id"
                            class="flex size-14 items-center justify-center rounded-2xl border border-border bg-card"
                        >
                            <component
                                :is="app.logo"
                                class="size-7 text-primary-strong"
                                :class="app.logoClass"
                                aria-hidden="true"
                            />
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
