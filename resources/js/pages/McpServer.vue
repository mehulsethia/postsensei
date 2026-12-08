<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowUpRight, IconCheck, IconCopy } from '@tabler/icons-vue';
import Google from '@thesvg/vue/google';
import { useClipboard } from '@vueuse/core';
import { computed, ref } from 'vue';

import AgentLogoTile from '@/components/landing/agents/AgentLogoTile.vue';
import AgentSections from '@/components/landing/agents/AgentSections.vue';
import AgentSetup from '@/components/landing/agents/AgentSetup.vue';
import LandingAgentDemo from '@/components/landing/LandingAgentDemo.vue';
import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import LandingFaq from '@/components/landing/LandingFaq.vue';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingHeader from '@/components/landing/LandingHeader.vue';
import LandingPageHero from '@/components/landing/LandingPageHero.vue';
import LandingTiltFrame from '@/components/landing/LandingTiltFrame.vue';
import { Button } from '@/components/ui/button';
import { useGoogleSignup } from '@/composables/landing/useGoogleSignup';
import {
    AGENT_ASKS,
    type AgentAsk,
    ANY_AGENT,
    MARKETING_AGENTS,
    type MarketingAgent,
    MCP_FAQ,
} from '@/lib/agents';
import { signupHref } from '@/lib/landing';
import { mcpAppLogos, mcpClients } from '@/lib/mcpClients';
import { show as agentShow, index as agentsIndex } from '@/routes/agents';

/**
 * What a browser sees at the MCP URL (`/mcp`): the URL to paste into an AI, how connecting
 * works and what the AI can then do (English only, like the landing page, DECISIONS.md 017).
 * AI apps posting to the same URL reach the MCP server, never this page.
 */
defineProps<{
    mcpUrl: string;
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

const demoIndex = ref(0);

const { googleEnabled, googleUrl } = useGoogleSignup();

const { copy, copied } = useClipboard({ legacy: true });

const copyLabel = computed((): string => {
    if (copied.value) {
        return 'Copied';
    }

    return 'Copy';
});

const copyUrl = (url: string): void => {
    void copy(url);
};

const askBody = (ask: AgentAsk): string => ask.body(ANY_AGENT);

const agentHref = (agent: MarketingAgent): string => agentShow.url(agent.slug);

const agentTestId = (agent: MarketingAgent): string =>
    `mcp-agent-${agent.slug}`;
</script>

<template>
    <div
        class="min-h-screen bg-background text-foreground antialiased"
        data-testid="mcp-page"
    >
        <Head title="PostSensei MCP server: connect Claude, ChatGPT or any AI">
            <meta name="description" :content="ANY_AGENT.intro" />
        </Head>

        <LandingHeader />

        <main>
            <LandingPageHero
                :title="ANY_AGENT.headline"
                :description="ANY_AGENT.intro"
                title-test-id="mcp-hero-title"
            >
                <template #eyebrow>
                    <LandingEyebrow label="MCP server" />
                </template>

                <div
                    class="mt-9 max-w-xl overflow-hidden rounded-[1.25rem] bg-primary-strong text-white shadow-[0_30px_60px_-35px_rgb(22_22_22/0.6)]"
                >
                    <div
                        class="flex items-center justify-between gap-3 border-b border-white/10 px-4 py-2.5"
                    >
                        <p
                            class="flex items-center gap-2 font-mono text-xs text-white/55"
                        >
                            <span
                                class="size-1.5 animate-pulse rounded-full bg-primary motion-reduce:animate-none"
                                aria-hidden="true"
                            />
                            Paste this URL into your AI
                        </p>
                        <button
                            type="button"
                            class="flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium text-white/80 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-primary"
                            data-testid="mcp-url-copy"
                            @click="copyUrl(mcpUrl)"
                        >
                            <IconCheck
                                v-if="copied"
                                class="size-3.5 text-primary"
                            />
                            <IconCopy v-else class="size-3.5" />
                            {{ copyLabel }}
                        </button>
                    </div>
                    <p class="flex gap-3 px-4 py-4 font-mono text-base">
                        <span class="text-primary" aria-hidden="true">$</span>
                        <span class="break-all" data-testid="mcp-url">{{
                            mcpUrl
                        }}</span>
                    </p>
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <Button
                        as-child
                        size="lg"
                        class="group bg-primary-strong text-primary-strong-foreground hover:bg-primary hover:text-primary-foreground"
                    >
                        <a :href="signupHref()" data-testid="mcp-get-started">
                            Start for $0
                            <IconArrowUpRight
                                class="size-4 transition-transform group-hover:rotate-45"
                                aria-hidden="true"
                            />
                        </a>
                    </Button>
                    <Button
                        v-if="googleEnabled"
                        as-child
                        size="lg"
                        variant="outline"
                        class="bg-card"
                    >
                        <a :href="googleUrl" data-testid="mcp-google">
                            <Google class="size-4" aria-hidden="true" />
                            Join with Google
                        </a>
                    </Button>
                </div>
                <p
                    class="mt-5 font-mono text-xs tracking-[0.06em] text-muted-foreground"
                >
                    7 days free. Works with Claude, ChatGPT and any app that
                    speaks MCP.
                </p>

                <template #aside>
                    <figure>
                        <ul
                            class="grid grid-cols-4 border-t border-l border-border-strong bg-card/60"
                            aria-label="AI apps that connect"
                        >
                            <li
                                v-for="app in CHAT_APPS"
                                :key="app.id"
                                class="flex aspect-square items-center justify-center border-r border-b border-border-strong transition-colors hover:bg-landing-lime/60"
                            >
                                <component
                                    :is="app.logo"
                                    class="size-8 text-primary-strong"
                                    :class="app.logoClass"
                                    aria-hidden="true"
                                />
                            </li>
                        </ul>
                        <figcaption
                            class="mt-4 font-mono text-xs tracking-[0.06em] text-muted-foreground"
                        >
                            One URL for every app that speaks MCP.
                        </figcaption>
                    </figure>
                </template>

                <template #below>
                    <LandingTiltFrame
                        label="Watch your AI plan a week"
                        note="Sample week, sample posts"
                    >
                        <LandingAgentDemo v-model:agent="demoIndex" />
                    </LandingTiltFrame>
                </template>
            </LandingPageHero>

            <AgentSections :agent="ANY_AGENT" />
            <AgentSetup :agent="ANY_AGENT" :mcp-url="mcpUrl" />

            <section
                class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:py-28"
                aria-labelledby="mcp-asks-title"
            >
                <div
                    class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:items-end"
                >
                    <div>
                        <LandingEyebrow label="What to ask" />
                        <h2
                            id="mcp-asks-title"
                            class="mt-5 max-w-2xl text-[clamp(2rem,3.6vw,3rem)] leading-[1.02] font-semibold tracking-[-0.035em]"
                        >
                            What you can ask your AI agent
                        </h2>
                    </div>
                    <p
                        class="max-w-md text-lg text-muted-foreground lg:justify-self-end"
                    >
                        Ask once, and PostSensei keeps doing it for you.
                    </p>
                </div>
                <ul
                    class="mt-14 grid border-t border-l border-border sm:grid-cols-2 lg:grid-cols-4"
                >
                    <li
                        v-for="ask in AGENT_ASKS"
                        :key="ask.title"
                        class="group border-r border-b border-border p-6 transition-colors hover:bg-card sm:p-8"
                    >
                        <span
                            class="flex size-10 items-center justify-center rounded-lg bg-primary text-primary-strong transition-transform duration-300 group-hover:-rotate-6"
                        >
                            <component
                                :is="ask.icon"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </span>
                        <h3
                            class="mt-8 text-lg font-semibold tracking-[-0.02em]"
                        >
                            {{ ask.title }}
                        </h3>
                        <p class="mt-2 leading-relaxed text-muted-foreground">
                            {{ askBody(ask) }}
                        </p>
                    </li>
                </ul>
            </section>

            <LandingFaq :entries="MCP_FAQ" />

            <section
                class="border-t border-border"
                aria-labelledby="mcp-agents-title"
            >
                <div class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:py-24">
                    <div class="flex flex-wrap items-end justify-between gap-6">
                        <div>
                            <LandingEyebrow label="AI agents" />
                            <h2
                                id="mcp-agents-title"
                                class="mt-5 max-w-2xl text-[clamp(1.8rem,3.2vw,2.6rem)] leading-[1.04] font-semibold tracking-[-0.035em]"
                            >
                                Set up with your agent
                            </h2>
                        </div>
                        <Link
                            :href="agentsIndex()"
                            class="group inline-flex items-center gap-1.5 rounded-sm text-sm font-medium text-primary-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                            data-testid="mcp-all-agents"
                        >
                            See every AI agent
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
                            v-for="agent in MARKETING_AGENTS"
                            :key="agent.slug"
                            class="border-r border-b border-border"
                        >
                            <Link
                                :href="agentHref(agent)"
                                class="group relative flex h-full items-center gap-3 p-5 transition-colors hover:bg-card focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
                                :data-testid="agentTestId(agent)"
                            >
                                <span
                                    class="absolute inset-x-0 bottom-0 h-0.5 origin-left scale-x-0 bg-primary transition-transform duration-300 group-hover:scale-x-100"
                                    aria-hidden="true"
                                />
                                <AgentLogoTile
                                    :agent="agent"
                                    class="size-10 transition-transform duration-300 group-hover:-rotate-6"
                                />
                                <span class="min-w-0">
                                    <span class="block font-semibold">{{
                                        agent.name
                                    }}</span>
                                    <span
                                        class="block text-sm text-muted-foreground"
                                        >{{ agent.tagline }}</span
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
