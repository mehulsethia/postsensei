<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowUpRight, IconSearch } from '@tabler/icons-vue';
import { computed, ref } from 'vue';

import AgentLogoTile from '@/components/landing/agents/AgentLogoTile.vue';
import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingHeader from '@/components/landing/LandingHeader.vue';
import LandingPageHero from '@/components/landing/LandingPageHero.vue';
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

/** "01", "02": the mono counter on each agent card. */
const agentNumber = (index: number): string =>
    String(index + 1).padStart(2, '0');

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
            <LandingPageHero
                title="AI agents that run your social media"
                description="Pick the AI agent you already use. Each one connects to PostSensei over MCP to plan, write, schedule and report on every network, in your voice."
            >
                <template #eyebrow>
                    <LandingEyebrow label="AI agents" />
                </template>

                <div class="relative mt-10 max-w-md">
                    <IconSearch
                        class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        v-model="search"
                        type="search"
                        placeholder="Search agents"
                        aria-label="Search agents"
                        class="h-12 rounded-full border-border-strong bg-card pl-11"
                        data-testid="agents-search"
                    />
                </div>
            </LandingPageHero>

            <section
                class="mx-auto max-w-7xl px-5 py-16 sm:px-8 lg:py-24"
                aria-label="AI agents"
            >
                <ul
                    v-if="hasResults"
                    class="grid border-t border-l border-border sm:grid-cols-2 lg:grid-cols-3"
                >
                    <li
                        v-for="(agent, index) in agents"
                        :key="agent.slug"
                        class="border-r border-b border-border"
                    >
                        <Link
                            :href="agentHref(agent)"
                            class="group relative flex h-full flex-col overflow-hidden p-7 transition-colors hover:bg-card focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring sm:p-8"
                            :data-testid="agentTestId(agent)"
                        >
                            <span
                                class="absolute inset-x-0 bottom-0 h-0.5 origin-left scale-x-0 bg-primary transition-transform duration-300 group-hover:scale-x-100"
                                aria-hidden="true"
                            />
                            <span class="flex items-start justify-between">
                                <AgentLogoTile
                                    :agent="agent"
                                    class="size-12 transition-transform duration-300 group-hover:-rotate-6"
                                />
                                <span
                                    class="font-mono text-xs tracking-[0.14em] text-muted-foreground"
                                    >{{ agentNumber(index) }}</span
                                >
                            </span>
                            <span
                                class="mt-8 text-xl font-semibold tracking-[-0.02em]"
                                >{{ agent.name }}</span
                            >
                            <span class="mt-1.5 text-muted-foreground">{{
                                agent.tagline
                            }}</span>
                            <span
                                class="mt-auto flex items-center gap-1.5 pt-8 text-sm font-medium text-primary-text"
                            >
                                Connect to PostSensei
                                <IconArrowUpRight
                                    class="size-4 transition-transform group-hover:rotate-45"
                                    aria-hidden="true"
                                />
                            </span>
                        </Link>
                    </li>
                </ul>
                <div
                    v-else
                    class="border border-dashed border-border-strong px-6 py-16 text-center"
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
                class="border-t border-border"
                aria-labelledby="agents-chat-apps-title"
            >
                <div
                    class="mx-auto grid max-w-7xl gap-12 px-5 py-20 sm:px-8 lg:grid-cols-2 lg:items-center lg:py-24"
                >
                    <div>
                        <LandingEyebrow label="Chat apps" />
                        <h2
                            id="agents-chat-apps-title"
                            class="mt-5 text-[clamp(1.8rem,3.2vw,2.6rem)] leading-[1.04] font-semibold tracking-[-0.035em]"
                        >
                            Or use the AI you already chat with
                        </h2>
                        <p
                            class="mt-4 max-w-lg text-lg leading-relaxed text-muted-foreground"
                        >
                            Claude, ChatGPT and any app that speaks MCP connect
                            the same way: one URL, then sign in.
                        </p>
                        <a
                            :href="aiDocsUrl"
                            class="group mt-6 inline-flex items-center gap-1.5 rounded-sm text-sm font-medium text-primary-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                            data-testid="agents-ai-docs"
                        >
                            How to connect your AI
                            <IconArrowUpRight
                                class="size-4 transition-transform group-hover:rotate-45"
                                aria-hidden="true"
                            />
                        </a>
                    </div>
                    <ul
                        class="grid grid-cols-4 border-t border-l border-border sm:grid-cols-4"
                    >
                        <li
                            v-for="app in CHAT_APPS"
                            :key="app.id"
                            class="flex aspect-square items-center justify-center border-r border-b border-border transition-colors hover:bg-landing-lime/50"
                        >
                            <component
                                :is="app.logo"
                                class="size-8 text-primary-strong"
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
