<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowRight } from '@tabler/icons-vue';
import { computed } from 'vue';

import AgentHero from '@/components/landing/agents/AgentHero.vue';
import AgentLogoTile from '@/components/landing/agents/AgentLogoTile.vue';
import AgentSections from '@/components/landing/agents/AgentSections.vue';
import AgentSetup from '@/components/landing/agents/AgentSetup.vue';
import LandingFaq from '@/components/landing/LandingFaq.vue';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingHeader from '@/components/landing/LandingHeader.vue';
import {
    AGENT_ASKS,
    type AgentAsk,
    agentFaq,
    findAgent,
    type MarketingAgent,
    otherAgents,
} from '@/lib/agents';
import { show as agentShow, index as agentsIndex } from '@/routes/agents';

/** One AI agent's page at `/agents/{agent}` (English only, DECISIONS.md 017). */
const props = defineProps<{
    agent: string;
    mcpUrl: string;
    sourceCodeUrl: string;
    docsUrl: string;
    privacyUrl: string;
    termsUrl: string;
}>();

const current = computed((): MarketingAgent => findAgent(props.agent));

const title = computed(
    (): string =>
        `${current.value.name} + PostSensei: run social media over MCP`,
);

const description = computed((): string => current.value.intro);

const asksHeading = computed(
    (): string => `What you can ask ${current.value.name}`,
);

const faq = computed(() => agentFaq(current.value));

const others = computed((): MarketingAgent[] =>
    otherAgents(current.value.slug),
);

const askBody = (ask: AgentAsk): string => ask.body(current.value.name);

const agentHref = (agent: MarketingAgent): string => agentShow.url(agent.slug);

const agentTestId = (agent: MarketingAgent): string =>
    `agent-other-${agent.slug}`;
</script>

<template>
    <div
        class="min-h-screen bg-background text-foreground antialiased"
        data-testid="agent-page"
    >
        <Head :title="title">
            <meta name="description" :content="description" />
        </Head>

        <LandingHeader />

        <main>
            <AgentHero :agent="current" />
            <AgentSections :agent="current" />
            <AgentSetup :agent="current" :mcp-url="mcpUrl" />

            <section
                class="mx-auto max-w-6xl px-6 py-20"
                aria-labelledby="agent-asks-title"
            >
                <h2
                    id="agent-asks-title"
                    class="text-[clamp(2rem,4vw,3rem)] leading-[1] font-bold tracking-[-0.04em]"
                >
                    {{ asksHeading }}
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

            <LandingFaq :entries="faq" />

            <section
                class="mx-auto max-w-6xl px-6 pb-24"
                aria-labelledby="agent-others-title"
            >
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2
                        id="agent-others-title"
                        class="text-[clamp(1.8rem,3.4vw,2.6rem)] leading-[1] font-bold tracking-[-0.04em]"
                    >
                        More AI agents that run PostSensei
                    </h2>
                    <Link
                        :href="agentsIndex()"
                        class="flex items-center gap-1.5 text-sm font-medium text-primary-text hover:underline"
                        data-testid="agent-all-agents"
                    >
                        See every AI agent
                        <IconArrowRight class="size-4" />
                    </Link>
                </div>
                <ul class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <li v-for="agent in others" :key="agent.slug">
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
