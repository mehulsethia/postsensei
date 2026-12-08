<script setup lang="ts">
import { IconArrowUpRight, IconPlus } from '@tabler/icons-vue';
import Google from '@thesvg/vue/google';
import { computed, ref } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import AgentLogoTile from '@/components/landing/agents/AgentLogoTile.vue';
import LandingAgentDemo from '@/components/landing/LandingAgentDemo.vue';
import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import LandingPageHero from '@/components/landing/LandingPageHero.vue';
import LandingTiltFrame from '@/components/landing/LandingTiltFrame.vue';
import { Button } from '@/components/ui/button';
import { useGoogleSignup } from '@/composables/landing/useGoogleSignup';
import type { MarketingAgent } from '@/lib/agents';
import { type LandingAgent, signupHref } from '@/lib/landing';

/**
 * An agent page's first screen: the agent joined to PostSensei, the promise and the ways in,
 * then the desktop demo of this agent planning a week, which lies flat as it scrolls in.
 */
const props = defineProps<{
    agent: MarketingAgent;
}>();

const demoIndex = ref(0);

const { googleEnabled, googleUrl } = useGoogleSignup();

const demoLabel = computed(
    (): string => `Watch ${props.agent.name} plan a week`,
);

/** The demo speaks as the agent's chat persona, with the agent's logo. */
const demoAgents = computed((): LandingAgent[] => [
    {
        name: props.agent.chatName,
        logo: props.agent.logo,
        logoClass: props.agent.logoClass,
    },
]);
</script>

<template>
    <div data-testid="agent-hero">
        <LandingPageHero
            :title="agent.headline"
            :description="agent.intro"
            title-test-id="agent-hero-title"
        >
            <template #eyebrow>
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-2" aria-hidden="true">
                        <AgentLogoTile
                            :agent="agent"
                            class="size-11 -rotate-6"
                        />
                        <IconPlus class="size-4 text-muted-foreground" />
                        <span
                            class="flex size-11 rotate-6 items-center justify-center rounded-xl bg-primary-strong text-2xl text-primary"
                        >
                            <AppLogo variant="mark" />
                        </span>
                    </div>
                    <LandingEyebrow label="AI agent" />
                </div>
            </template>

            <div class="mt-9 flex flex-wrap items-center gap-3">
                <Button
                    as-child
                    size="lg"
                    class="group bg-primary-strong text-primary-strong-foreground hover:bg-primary hover:text-primary-foreground"
                >
                    <a
                        :href="signupHref()"
                        data-testid="agent-get-started-hero"
                    >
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
                    <a :href="googleUrl" data-testid="agent-google">
                        <Google class="size-4" aria-hidden="true" />
                        Join with Google
                    </a>
                </Button>
            </div>
            <p
                class="mt-5 flex items-center gap-2 font-mono text-xs tracking-[0.06em] text-muted-foreground"
            >
                <span
                    class="size-1.5 animate-pulse rounded-full bg-primary motion-reduce:animate-none"
                    aria-hidden="true"
                />
                7 days free. Connects over MCP in two minutes.
            </p>

            <template #below>
                <LandingTiltFrame
                    :label="demoLabel"
                    note="Sample week, sample posts"
                >
                    <LandingAgentDemo
                        v-model:agent="demoIndex"
                        :agents="demoAgents"
                    />
                </LandingTiltFrame>
            </template>
        </LandingPageHero>
    </div>
</template>
