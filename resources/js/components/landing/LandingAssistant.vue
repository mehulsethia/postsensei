<script setup lang="ts">
import { IconCircleCheckFilled, IconLoader2 } from '@tabler/icons-vue';
import { ref } from 'vue';

import { useDemoPlayback, wait } from '@/composables/landing/useDemoPlayback';
import { AI_TOOLS, ASSISTANT_STEPS } from '@/lib/landing';
import { mcpAppLogos, mcpClients } from '@/lib/mcpClients';

/**
 * Your AI: the one dark band of the page. The steps to connect an AI, the tools it calls in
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

const stepNumber = (index: number): number => index + 1;

const toolIsDone = (index: number): boolean => index < called.value;

const toolIsRunning = (index: number): boolean => index === called.value;

const toolClass = (index: number): string => {
    if (toolIsDone(index)) {
        return 'text-white';
    }

    if (toolIsRunning(index)) {
        return 'text-white/80';
    }

    return 'text-white/30';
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
        class="scroll-mt-24 px-3 py-10 sm:px-4"
        aria-labelledby="landing-assistant-title"
    >
        <div
            class="overflow-hidden rounded-[2rem] bg-primary-strong text-white sm:rounded-[2.5rem]"
        >
            <div
                class="mx-auto grid max-w-6xl gap-14 px-6 py-20 lg:grid-cols-[1fr_1fr] lg:items-center lg:py-28"
            >
                <div>
                    <h2
                        id="landing-assistant-title"
                        class="text-[clamp(2.1rem,4vw,3.2rem)] leading-[1] font-bold tracking-[-0.04em]"
                    >
                        Your AI does the work. PostSensei keeps it sounding like
                        you.
                    </h2>
                    <p class="mt-6 text-lg leading-relaxed text-white/70">
                        Connect Claude, ChatGPT or any app that speaks MCP. It
                        reads your Brand Brain and each network's playbook
                        before it writes a word, and you approve what goes out.
                    </p>

                    <ol class="mt-10 space-y-6">
                        <li
                            v-for="(step, index) in ASSISTANT_STEPS"
                            :key="step.name"
                            class="flex gap-4"
                        >
                            <span
                                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-bold text-primary-strong"
                                >{{ stepNumber(index) }}</span
                            >
                            <div>
                                <h3 class="font-semibold">{{ step.name }}</h3>
                                <p class="mt-1 leading-relaxed text-white/65">
                                    {{ step.description }}
                                </p>
                            </div>
                        </li>
                    </ol>
                </div>

                <div ref="root">
                    <div
                        class="rounded-[1.5rem] border border-white/10 bg-white/[0.04] p-5 sm:p-6"
                        aria-hidden="true"
                    >
                        <p class="text-sm text-white/60">
                            Tools your AI calls in PostSensei
                        </p>
                        <ul class="mt-4 space-y-2.5 font-mono text-sm">
                            <li
                                v-for="(tool, index) in AI_TOOLS"
                                :key="tool"
                                class="flex items-center gap-3 rounded-xl border border-white/10 px-3.5 py-2.5 transition-colors duration-300"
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

                    <p class="mt-8 text-sm text-white/60">Works with</p>
                    <ul class="mt-3 flex flex-wrap gap-2.5">
                        <li
                            v-for="app in APP_LOGOS"
                            :key="app.id"
                            class="flex size-12 items-center justify-center rounded-2xl bg-white"
                        >
                            <component
                                :is="app.logo"
                                class="size-6 text-primary-strong"
                                :class="app.logoClass"
                            />
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
</template>
