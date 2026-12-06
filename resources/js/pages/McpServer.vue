<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowRight, IconCheck, IconCopy } from '@tabler/icons-vue';
import Google from '@thesvg/vue/google';
import { useClipboard } from '@vueuse/core';
import { computed, ref } from 'vue';

import AgentLogoTile from '@/components/landing/agents/AgentLogoTile.vue';
import AgentSections from '@/components/landing/agents/AgentSections.vue';
import AgentSetup from '@/components/landing/agents/AgentSetup.vue';
import LandingAgentDemo from '@/components/landing/LandingAgentDemo.vue';
import LandingFaq from '@/components/landing/LandingFaq.vue';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingHeader from '@/components/landing/LandingHeader.vue';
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
            <section class="relative px-3 pt-3 sm:px-4 sm:pt-4">
                <div
                    class="relative overflow-hidden rounded-[2rem] bg-gradient-to-b from-landing-lime via-landing-lime/60 to-background px-5 pt-32 pb-10 sm:rounded-[2.5rem] sm:pt-40"
                >
                    <div class="relative mx-auto max-w-4xl text-center">
                        <h1
                            class="text-[clamp(2.6rem,6.4vw,5rem)] leading-[0.98] font-bold tracking-[-0.045em] text-balance"
                            data-testid="mcp-hero-title"
                        >
                            {{ ANY_AGENT.headline }}
                        </h1>
                        <p
                            class="mx-auto mt-7 max-w-2xl text-lg leading-relaxed text-muted-foreground sm:text-xl"
                        >
                            {{ ANY_AGENT.intro }}
                        </p>

                        <div
                            class="mx-auto mt-9 max-w-xl rounded-2xl border border-border bg-card p-4 text-left shadow-sm"
                        >
                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <p class="text-sm text-muted-foreground">
                                    Paste this URL into your AI
                                </p>
                                <button
                                    type="button"
                                    class="flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                                    data-testid="mcp-url-copy"
                                    @click="copyUrl(mcpUrl)"
                                >
                                    <IconCheck
                                        v-if="copied"
                                        class="size-3.5 text-primary-text"
                                    />
                                    <IconCopy v-else class="size-3.5" />
                                    {{ copyLabel }}
                                </button>
                            </div>
                            <p
                                class="mt-2 font-mono text-base break-all"
                                data-testid="mcp-url"
                            >
                                {{ mcpUrl }}
                            </p>
                        </div>

                        <div
                            class="mt-8 flex flex-wrap items-center justify-center gap-3"
                        >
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
                            <Button as-child size="lg">
                                <a
                                    :href="signupHref()"
                                    data-testid="mcp-get-started"
                                >
                                    Start for $0
                                    <IconArrowRight class="size-4" />
                                </a>
                            </Button>
                        </div>
                        <p class="mt-5 text-sm text-muted-foreground">
                            7 days free. Works with Claude, ChatGPT and any app
                            that speaks MCP.
                        </p>

                        <ul
                            class="mt-8 flex flex-wrap justify-center gap-2.5"
                            aria-label="AI apps that connect"
                        >
                            <li
                                v-for="app in CHAT_APPS"
                                :key="app.id"
                                class="flex size-12 items-center justify-center rounded-2xl border border-border bg-card"
                            >
                                <component
                                    :is="app.logo"
                                    class="size-6 text-primary-strong"
                                    :class="app.logoClass"
                                    aria-hidden="true"
                                />
                            </li>
                        </ul>
                    </div>

                    <div class="relative mx-auto mt-16 max-w-6xl">
                        <LandingAgentDemo v-model:agent="demoIndex" />
                    </div>
                </div>
            </section>

            <AgentSections :agent="ANY_AGENT" />
            <AgentSetup :agent="ANY_AGENT" :mcp-url="mcpUrl" />

            <section
                class="mx-auto max-w-6xl px-6 py-20"
                aria-labelledby="mcp-asks-title"
            >
                <h2
                    id="mcp-asks-title"
                    class="text-[clamp(2rem,4vw,3rem)] leading-[1] font-bold tracking-[-0.04em]"
                >
                    What you can ask your AI agent
                </h2>
                <p class="mt-4 text-lg text-muted-foreground">
                    Ask once, and PostSensei keeps doing it for you.
                </p>
                <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <li
                        v-for="ask in AGENT_ASKS"
                        :key="ask.title"
                        class="rounded-[1.5rem] border border-border bg-card p-6"
                    >
                        <span
                            class="flex size-10 items-center justify-center rounded-xl bg-primary text-primary-strong"
                        >
                            <component
                                :is="ask.icon"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </span>
                        <h3 class="mt-5 font-semibold">{{ ask.title }}</h3>
                        <p class="mt-2 leading-relaxed text-muted-foreground">
                            {{ askBody(ask) }}
                        </p>
                    </li>
                </ul>
            </section>

            <LandingFaq :entries="MCP_FAQ" />

            <section
                class="mx-auto max-w-6xl px-6 pb-24"
                aria-labelledby="mcp-agents-title"
            >
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2
                        id="mcp-agents-title"
                        class="text-[clamp(1.8rem,3.4vw,2.6rem)] leading-[1] font-bold tracking-[-0.04em]"
                    >
                        Set up with your agent
                    </h2>
                    <Link
                        :href="agentsIndex()"
                        class="flex items-center gap-1.5 text-sm font-medium text-primary-text hover:underline"
                        data-testid="mcp-all-agents"
                    >
                        See every AI agent
                        <IconArrowRight class="size-4" />
                    </Link>
                </div>
                <ul class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <li v-for="agent in MARKETING_AGENTS" :key="agent.slug">
                        <Link
                            :href="agentHref(agent)"
                            class="flex h-full items-center gap-3 rounded-2xl border border-border bg-card p-4 transition-colors hover:border-border-strong"
                            :data-testid="agentTestId(agent)"
                        >
                            <AgentLogoTile :agent="agent" class="size-10" />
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
