<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowUpRight } from '@tabler/icons-vue';
import { computed } from 'vue';

import AgentHero from '@/components/landing/agents/AgentHero.vue';
import AgentLogoTile from '@/components/landing/agents/AgentLogoTile.vue';
import AgentSections from '@/components/landing/agents/AgentSections.vue';
import AgentSetup from '@/components/landing/agents/AgentSetup.vue';
import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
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

const askBody = (ask: AgentAsk): string => ask.body(current.value);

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
                class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:py-28"
                aria-labelledby="agent-asks-title"
            >
                <div
                    class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:items-end"
                >
                    <div>
                        <LandingEyebrow label="What to ask" />
                        <h2
                            id="agent-asks-title"
                            class="mt-5 max-w-2xl text-[clamp(2rem,3.6vw,3rem)] leading-[1.02] font-semibold tracking-[-0.035em]"
                        >
                            {{ asksHeading }}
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

            <LandingFaq :entries="faq" />

            <section
                class="border-t border-border"
                aria-labelledby="agent-others-title"
            >
                <div class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:py-24">
                    <div class="flex flex-wrap items-end justify-between gap-6">
                        <div>
                            <LandingEyebrow label="More agents" />
                            <h2
                                id="agent-others-title"
                                class="mt-5 max-w-2xl text-[clamp(1.8rem,3.2vw,2.6rem)] leading-[1.04] font-semibold tracking-[-0.035em]"
                            >
                                More AI agents that run PostSensei
                            </h2>
                        </div>
                        <Link
                            :href="agentsIndex()"
                            class="group inline-flex items-center gap-1.5 rounded-sm text-sm font-medium text-primary-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                            data-testid="agent-all-agents"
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
                            v-for="agent in others"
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
