<script setup lang="ts">
import { IconCheck, IconCopy, IconPlugConnected } from '@tabler/icons-vue';
import { useClipboard } from '@vueuse/core';
import { computed } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import AgentLogoTile from '@/components/landing/agents/AgentLogoTile.vue';
import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import { connectMessage, type MarketingAgent } from '@/lib/agents';

/**
 * How to connect the agent: its three steps, what to paste (a message to send it, or the MCP
 * URL for a settings form), and a mock of the screen where PostSensei asks to authorize it.
 */
const props = defineProps<{
    agent: MarketingAgent;
    mcpUrl: string;
}>();

const { copy, copied } = useClipboard({ legacy: true });

const heading = computed(
    (): string => `Connect ${props.agent.name} to PostSensei in two minutes`,
);

const pasteLabel = computed((): string => {
    if (props.agent.connectMessage === null) {
        return 'PostSensei’s MCP URL';
    }

    return `Send ${props.agent.name}`;
});

/** What the visitor copies: the message to send, or the bare URL. */
const pasteText = computed((): string => {
    const message = connectMessage(props.agent, props.mcpUrl);

    if (message === null) {
        return props.mcpUrl;
    }

    return message;
});

const authorizeTitle = computed(
    (): string => `Authorize ${props.agent.authorizes}`,
);

const copyLabel = computed((): string => {
    if (copied.value) {
        return 'Copied';
    }

    return 'Copy';
});

const copyPasteText = (): void => {
    void copy(pasteText.value);
};

/** "01", "02", "03": the mono counter on each step. */
const stepNumber = (index: number): string =>
    String(index + 1).padStart(2, '0');
</script>

<template>
    <section
        id="connect"
        class="landing-band-dots relative scroll-mt-16 overflow-hidden bg-primary-strong text-white"
        aria-labelledby="agent-setup-title"
        data-testid="agent-setup"
    >
        <div>
            <div
                class="relative mx-auto grid max-w-7xl gap-14 px-5 py-20 sm:px-8 lg:grid-cols-2 lg:items-center lg:py-28"
            >
                <div>
                    <LandingEyebrow label="Connect" tone="dark" />
                    <h2
                        id="agent-setup-title"
                        class="mt-5 text-[clamp(2.1rem,3.6vw,3.1rem)] leading-[1.02] font-semibold tracking-[-0.035em]"
                    >
                        {{ heading }}
                    </h2>
                    <p class="mt-6 text-lg leading-relaxed text-white/70">
                        One URL and you are done. No code, no API keys.
                    </p>

                    <ol class="mt-10 border-t border-white/10">
                        <li
                            v-for="(step, index) in agent.setup"
                            :key="step.title"
                            class="flex gap-5 border-b border-white/10 py-5"
                        >
                            <span
                                class="pt-0.5 font-mono text-sm text-primary"
                                >{{ stepNumber(index) }}</span
                            >
                            <div>
                                <h3 class="font-semibold">{{ step.title }}</h3>
                                <p class="mt-1 leading-relaxed text-white/65">
                                    {{ step.body }}
                                </p>
                            </div>
                        </li>
                    </ol>

                    <div
                        class="mt-10 rounded-2xl border border-white/10 bg-white/[0.04] p-4"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm text-white/60">
                                {{ pasteLabel }}
                            </p>
                            <button
                                type="button"
                                class="flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium text-white/80 transition-colors hover:bg-white/10 hover:text-white"
                                data-testid="agent-setup-copy"
                                @click="copyPasteText"
                            >
                                <IconCheck
                                    v-if="copied"
                                    class="size-3.5 text-primary"
                                />
                                <IconCopy v-else class="size-3.5" />
                                {{ copyLabel }}
                            </button>
                        </div>
                        <p
                            class="mt-2 font-mono text-sm break-all text-white"
                            data-testid="agent-setup-paste"
                        >
                            {{ pasteText }}
                        </p>
                    </div>
                </div>

                <div
                    class="mx-auto w-full max-w-sm rotate-[1.5deg] rounded-[1.5rem] bg-card p-6 text-foreground shadow-2xl ring-8 ring-white/5 transition-transform duration-500 hover:rotate-0"
                    aria-hidden="true"
                >
                    <div class="flex items-center justify-center gap-3">
                        <AgentLogoTile :agent="agent" class="size-12" />
                        <IconPlugConnected
                            class="size-5 text-muted-foreground"
                        />
                        <span
                            class="flex size-12 items-center justify-center rounded-xl border border-border bg-card text-2xl shadow-sm"
                        >
                            <AppLogo variant="mark" />
                        </span>
                    </div>
                    <p class="mt-6 text-center text-xs text-muted-foreground">
                        Connecting to PostSensei
                    </p>
                    <p class="mt-1 text-center text-lg font-bold">
                        {{ authorizeTitle }}
                    </p>
                    <p class="mt-4 text-sm text-muted-foreground">
                        This app will be able to use PostSensei's MCP tools in
                        the workspace you pick.
                    </p>
                    <div
                        class="mt-4 space-y-2 rounded-xl border border-border p-3 text-sm"
                    >
                        <p class="flex justify-between gap-3">
                            <span class="text-muted-foreground">Workspace</span>
                            <span class="font-medium">My brand</span>
                        </p>
                        <p class="flex justify-between gap-3">
                            <span class="text-muted-foreground"
                                >Permission</span
                            >
                            <span class="font-medium">Use MCP server</span>
                        </p>
                    </div>
                    <div class="mt-5 grid grid-cols-2 gap-2 text-sm">
                        <span
                            class="rounded-lg border border-border py-2 text-center font-medium"
                            >Cancel</span
                        >
                        <span
                            class="rounded-lg bg-primary py-2 text-center font-medium text-primary-strong"
                            >Authorize</span
                        >
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
/* A faint dot field over the ink band, fading out toward the bottom. */
.landing-band-dots::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image: radial-gradient(
        rgb(255 255 255 / 0.12) 1px,
        transparent 1.2px
    );
    background-size: 22px 22px;
    mask-image: linear-gradient(to bottom, black, transparent 85%);
    pointer-events: none;
}
</style>
