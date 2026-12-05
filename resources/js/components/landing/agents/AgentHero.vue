<script setup lang="ts">
import { IconArrowRight, IconPlus } from '@tabler/icons-vue';
import Google from '@thesvg/vue/google';
import { computed, ref } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import AgentLogoTile from '@/components/landing/agents/AgentLogoTile.vue';
import LandingAgentDemo from '@/components/landing/LandingAgentDemo.vue';
import { Button } from '@/components/ui/button';
import { useGoogleSignup } from '@/composables/landing/useGoogleSignup';
import type { MarketingAgent } from '@/lib/agents';
import { type LandingAgent, signupHref } from '@/lib/landing';

/**
 * An agent page's first screen: the agent and PostSensei side by side, the promise, the ways
 * in, and the desktop demo with this agent planning a week in PostSensei.
 */
const props = defineProps<{
    agent: MarketingAgent;
}>();

const demoIndex = ref(0);

const { googleEnabled, googleUrl } = useGoogleSignup();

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
    <section
        class="relative px-3 pt-3 sm:px-4 sm:pt-4"
        data-testid="agent-hero"
    >
        <div
            class="relative overflow-hidden rounded-[2rem] bg-gradient-to-b from-landing-lime via-landing-lime/60 to-background px-5 pt-32 pb-10 sm:rounded-[2.5rem] sm:pt-40"
        >
            <div class="relative mx-auto max-w-4xl text-center">
                <div
                    class="flex items-center justify-center gap-3"
                    aria-hidden="true"
                >
                    <AgentLogoTile :agent="agent" class="size-16" />
                    <IconPlus class="size-5 text-muted-foreground" />
                    <span
                        class="flex size-16 items-center justify-center rounded-xl border border-border bg-card text-4xl shadow-sm"
                    >
                        <AppLogo variant="mark" />
                    </span>
                </div>
                <h1
                    class="mt-8 text-[clamp(2.6rem,6.4vw,5rem)] leading-[0.98] font-bold tracking-[-0.045em] text-balance"
                    data-testid="agent-hero-title"
                >
                    {{ agent.headline }}
                </h1>
                <p
                    class="mx-auto mt-7 max-w-2xl text-lg leading-relaxed text-muted-foreground sm:text-xl"
                >
                    {{ agent.intro }}
                </p>

                <div
                    class="mt-9 flex flex-wrap items-center justify-center gap-3"
                >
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
                    <Button as-child size="lg">
                        <a
                            :href="signupHref()"
                            data-testid="agent-get-started-hero"
                        >
                            Start for $0
                            <IconArrowRight class="size-4" />
                        </a>
                    </Button>
                </div>
                <p class="mt-5 text-sm text-muted-foreground">
                    7 days free. Connects over MCP in two minutes.
                </p>
            </div>

            <div class="relative mx-auto mt-16 max-w-6xl">
                <LandingAgentDemo
                    v-model:agent="demoIndex"
                    :agents="demoAgents"
                />
            </div>
        </div>
    </section>
</template>
