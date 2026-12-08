<script setup lang="ts">
import { IconCircleCheckFilled, IconLoader2 } from '@tabler/icons-vue';
import { ref } from 'vue';

import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import { useDemoPlayback, wait } from '@/composables/landing/useDemoPlayback';
import { AI_TOOLS, ASSISTANT_STEPS } from '@/lib/landing';
import { mcpAppLogos, mcpClients } from '@/lib/mcpClients';

/**
 * Your AI: the one dark band of the page, edge to edge. The steps to connect an AI, the tools it calls in
 * PostSensei (ticking through as if a conversation were running), and the apps that connect.
 */
const APP_LOGOS = [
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

const root = ref<HTMLElement | null>(null);
const called = ref(0);

const stepNumber = (index: number): string =>
    String(index + 1).padStart(2, '0');

const toolIsDone = (index: number): boolean => index < called.value;

const toolIsRunning = (index: number): boolean => index === called.value;

const toolClass = (index: number): string => {
    if (toolIsDone(index)) {
        return 'border-primary text-white';
    }

    if (toolIsRunning(index)) {
        return 'border-white/40 text-white/80';
    }

    return 'border-white/10 text-white/30';
};

const showFinal = (): void => {
    called.value = AI_TOOLS.length;
};

const scene = async (isCurrent: () => boolean): Promise<void> => {
    called.value = 0;

    while (called.value < AI_TOOLS.length) {
        await wait(900);

        if (!isCurrent()) {
            return;
        }

        called.value += 1;
    }

    await wait(2600);
};

useDemoPlayback(root, scene, showFinal);
</script>

<template>
    <section
        id="your-ai"
        class="landing-ink relative scroll-mt-16 overflow-hidden bg-primary-strong text-white"
        aria-labelledby="landing-assistant-title"
    >
        <div class="relative mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:py-32">
            <div class="grid gap-14 lg:grid-cols-[1fr_1.05fr] lg:items-center">
                <div>
                    <LandingEyebrow number="04" label="Your AI" tone="dark" />
                    <h2
                        id="landing-assistant-title"
                        class="mt-5 text-[clamp(2.1rem,3.6vw,3.1rem)] leading-[1.02] font-semibold tracking-[-0.035em]"
                    >
                        Your AI does the work. PostSensei keeps it sounding like
                        you.
                    </h2>
                    <p
                        class="mt-6 max-w-xl text-lg leading-relaxed text-white/70"
                    >
                        Connect Claude, ChatGPT or any app that speaks MCP. It
                        reads your Brand Brain and each network's playbook
                        before it writes a word, and you approve what goes out.
                    </p>

                    <p class="mt-10 text-sm text-white/50">Works with</p>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        <li
                            v-for="app in APP_LOGOS"
                            :key="app.id"
                            class="flex size-11 items-center justify-center rounded-xl bg-white transition-transform duration-300 hover:-translate-y-1 hover:rotate-[-4deg]"
                        >
                            <component
                                :is="app.logo"
                                class="size-5 text-primary-strong"
                                :class="app.logoClass"
                            />
                        </li>
                    </ul>
                </div>

                <div ref="root">
                    <div
                        class="overflow-hidden rounded-[1.25rem] border border-white/12 bg-white/[0.03] shadow-[0_40px_120px_-40px_rgb(212_245_60/0.25)]"
                        aria-hidden="true"
                    >
                        <div
                            class="flex items-center gap-3 border-b border-white/10 px-4 py-3"
                        >
                            <span class="flex gap-1.5">
                                <span
                                    class="size-2.5 rounded-full bg-white/20"
                                />
                                <span
                                    class="size-2.5 rounded-full bg-white/20"
                                />
                                <span
                                    class="size-2.5 rounded-full bg-white/20"
                                />
                            </span>
                            <span class="font-mono text-xs text-white/50"
                                >mcp · postsensei</span
                            >
                            <span
                                class="ml-auto flex items-center gap-1.5 font-mono text-xs text-primary"
                            >
                                <span
                                    class="size-1.5 rounded-full bg-primary"
                                />
                                connected
                            </span>
                        </div>
                        <div class="p-5 sm:p-6">
                            <p
                                class="ml-auto max-w-[85%] rounded-2xl rounded-br-md bg-white/10 px-4 py-3 text-sm leading-relaxed"
                            >
                                Plan next week's posts from my Brand Brain.
                            </p>
                            <p class="mt-6 font-mono text-xs text-white/45">
                                Tools your AI calls in PostSensei
                            </p>
                            <ul class="mt-3 space-y-1 font-mono text-sm">
                                <li
                                    v-for="(tool, index) in AI_TOOLS"
                                    :key="tool"
                                    class="flex items-center gap-3 border-l-2 py-2 pl-3.5 transition-[color,border-color] duration-300"
                                    :class="toolClass(index)"
                                >
                                    <IconCircleCheckFilled
                                        v-if="toolIsDone(index)"
                                        class="size-4 shrink-0 text-primary"
                                    />
                                    <IconLoader2
                                        v-else-if="toolIsRunning(index)"
                                        class="size-4 shrink-0 animate-spin text-primary"
                                    />
                                    <span
                                        v-else
                                        class="size-4 shrink-0 rounded-full border border-white/25"
                                    />
                                    {{ tool }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <ol
                class="mt-20 grid gap-px overflow-hidden rounded-[1.25rem] border border-white/10 bg-white/10 md:grid-cols-3"
            >
                <li
                    v-for="(step, index) in ASSISTANT_STEPS"
                    :key="step.name"
                    class="bg-primary-strong p-6 lg:p-8"
                >
                    <span
                        class="font-mono text-4xl font-semibold text-primary"
                        >{{ stepNumber(index) }}</span
                    >
                    <h3 class="mt-5 text-lg font-semibold">{{ step.name }}</h3>
                    <p class="mt-2 leading-relaxed text-white/60">
                        {{ step.description }}
                    </p>
                </li>
            </ol>
        </div>
    </section>
</template>

<style scoped>
.landing-ink::before {
    position: absolute;
    inset: 0;
    background-image: radial-gradient(
        rgb(255 255 255 / 0.08) 1px,
        transparent 1.2px
    );
    background-size: 24px 24px;
    content: '';
    mask-image: radial-gradient(ellipse 60% 70% at 80% 40%, black, transparent);
}
</style>
