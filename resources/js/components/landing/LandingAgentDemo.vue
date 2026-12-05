<script setup lang="ts">
import {
    IconArrowUp,
    IconBulb,
    IconCalendarEvent,
    IconChevronLeft,
    IconChevronRight,
    IconCircleCheckFilled,
    IconHome,
    IconInbox,
    IconLayoutSidebar,
    IconLoader2,
    IconLock,
    IconPlus,
    IconRefresh,
    IconRepeat,
    IconTrendingUp,
} from '@tabler/icons-vue';
import { computed, ref, type Component } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { useDemoPlayback, wait } from '@/composables/landing/useDemoPlayback';
import {
    DEMO_DONE,
    DEMO_POSTS,
    DEMO_REQUEST,
    DEMO_SLOTS,
    DEMO_TOOLS,
    DEMO_WEEKDAYS,
    LANDING_AGENTS,
    type DemoPost,
    type LandingAgent,
} from '@/lib/landing';
import { Platform } from '@/types/platform';

/**
 * The hero's desktop: the user's own AI on the left asks PostSensei (on the right) to plan a
 * week. The request is typed, the tool calls tick off, and every post the AI schedules lands
 * on the calendar as it does. Each pass switches between Claude and ChatGPT.
 */
const RAIL_ICONS: Component[] = [IconHome, IconBulb];

const RAIL_ICONS_AFTER: Component[] = [IconInbox, IconTrendingUp, IconRepeat];

const RAIL_CHANNELS = [
    Platform.LinkedIn,
    Platform.Threads,
    Platform.Instagram,
    Platform.Facebook,
];

const TYPE_DELAY_MS = 22;

const props = withDefaults(
    defineProps<{
        /** The AIs the demo switches between, one per pass; an agent page passes its own. */
        agents?: LandingAgent[];
    }>(),
    { agents: () => LANDING_AGENTS },
);

const agentIndex = defineModel<number>('agent', { required: true });

const root = ref<HTMLElement | null>(null);
const typed = ref(0);
const sent = ref(false);
const toolsDone = ref(0);
const introShown = ref(false);
const postsShown = ref(0);
const done = ref(false);

const agent = computed(
    (): LandingAgent => props.agents[agentIndex.value % props.agents.length],
);

const isTyping = computed((): boolean => {
    if (sent.value) {
        return false;
    }

    return typed.value > 0;
});

const composerText = computed((): string => DEMO_REQUEST.slice(0, typed.value));

const composerPlaceholder = computed(
    (): string => `Reply to ${agent.value.name}...`,
);

const shownPosts = computed((): DemoPost[] =>
    DEMO_POSTS.slice(0, postsShown.value),
);

const scheduleLabel = computed(
    (): string =>
        `Schedule posts in PostSensei ${postsShown.value}/${DEMO_POSTS.length}`,
);

const showSchedule = computed((): boolean => postsShown.value > 0);

const toolIsDone = (index: number): boolean => index < toolsDone.value;

const toolIsVisible = (index: number): boolean => {
    if (!sent.value) {
        return false;
    }

    return index <= toolsDone.value;
};

const isNewest = (index: number): boolean => {
    if (done.value) {
        return false;
    }

    return index === postsShown.value - 1;
};

const chipStyle = (post: DemoPost): Record<string, string> => ({
    gridColumn: `${post.day + 1}`,
    gridRow: `${post.slot + 1}`,
});

/** The calendar chip shows the time only (`Mon 09:00` → `09:00`). */
const chipTime = (post: DemoPost): string => post.time.slice(4);

const chipClass = (index: number): string => {
    if (isNewest(index)) {
        return 'border-primary-strong ring-4 ring-primary/50';
    }

    return 'border-border-strong';
};

const agentTabClass = (index: number): string => {
    if (index === agentIndex.value % props.agents.length) {
        return 'bg-muted text-foreground';
    }

    return 'text-muted-foreground hover:text-foreground';
};

const reset = (): void => {
    typed.value = 0;
    sent.value = false;
    toolsDone.value = 0;
    introShown.value = false;
    postsShown.value = 0;
    done.value = false;
};

const showFinal = (): void => {
    typed.value = DEMO_REQUEST.length;
    sent.value = true;
    toolsDone.value = DEMO_TOOLS.length;
    introShown.value = true;
    postsShown.value = DEMO_POSTS.length;
    done.value = true;
};

const scene = async (isCurrent: () => boolean): Promise<void> => {
    reset();
    await wait(700);

    while (typed.value < DEMO_REQUEST.length) {
        if (!isCurrent()) {
            return;
        }

        typed.value += 1;
        await wait(TYPE_DELAY_MS);
    }

    await wait(450);
    sent.value = true;

    for (let index = 0; index < DEMO_TOOLS.length; index += 1) {
        await wait(1100);

        if (!isCurrent()) {
            return;
        }

        toolsDone.value = index + 1;
    }

    await wait(600);
    introShown.value = true;

    for (let index = 0; index < DEMO_POSTS.length; index += 1) {
        await wait(750);

        if (!isCurrent()) {
            return;
        }

        postsShown.value = index + 1;
    }

    await wait(700);
    done.value = true;
    await wait(4200);

    if (!isCurrent()) {
        return;
    }

    agentIndex.value = (agentIndex.value + 1) % props.agents.length;
};

const pickAgent = (index: number): void => {
    agentIndex.value = index;
};

useDemoPlayback(root, scene, showFinal);
</script>

<template>
    <figure
        ref="root"
        class="overflow-hidden rounded-[1.5rem] border border-border bg-card shadow-[0_40px_80px_-40px_rgb(22_22_22/0.35)]"
        data-testid="landing-agent-demo"
    >
        <figcaption class="sr-only">
            Your AI planning a week of posts in PostSensei: it reads your Brand
            Brain and the network playbooks, then schedules five posts on the
            calendar.
        </figcaption>
        <div class="flex h-11 items-center gap-3 border-b border-border px-4">
            <span class="flex gap-1.5" aria-hidden="true">
                <span class="size-3 rounded-full bg-border-strong" />
                <span class="size-3 rounded-full bg-border-strong" />
                <span class="size-3 rounded-full bg-border-strong" />
            </span>
            <IconLayoutSidebar class="size-4 text-muted-foreground" />
            <IconChevronLeft class="size-4 text-muted-foreground" />
            <IconChevronRight class="size-4 text-muted-foreground" />
            <div class="ml-auto flex items-center gap-1">
                <button
                    v-for="(item, index) in agents"
                    :key="item.name"
                    type="button"
                    class="flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="agentTabClass(index)"
                    @click="pickAgent(index)"
                >
                    <component
                        :is="item.logo"
                        class="size-3.5"
                        :class="item.logoClass"
                    />
                    {{ item.name }}
                </button>
            </div>
        </div>

        <div class="grid h-[34rem] lg:grid-cols-[0.92fr_1.28fr]">
            <!-- The AI's conversation -->
            <div class="flex min-h-0 flex-col border-border lg:border-r">
                <div
                    class="flex min-h-0 flex-1 flex-col justify-end gap-3 overflow-hidden px-5 pt-5 text-[0.82rem] leading-relaxed"
                >
                    <p
                        v-if="sent"
                        class="landing-pop ml-auto max-w-[88%] rounded-2xl rounded-br-md bg-muted px-3.5 py-2.5"
                    >
                        {{ composerText }}
                    </p>

                    <ul v-if="sent" class="space-y-1.5">
                        <li
                            v-for="(tool, index) in DEMO_TOOLS"
                            v-show="toolIsVisible(index)"
                            :key="tool"
                            class="landing-pop flex items-center gap-2 text-muted-foreground"
                        >
                            <IconCircleCheckFilled
                                v-if="toolIsDone(index)"
                                class="size-4 shrink-0 text-primary-text"
                            />
                            <IconLoader2
                                v-else
                                class="size-4 shrink-0 animate-spin"
                            />
                            {{ tool }}
                        </li>
                    </ul>

                    <div v-if="introShown" class="landing-pop flex gap-2.5">
                        <component
                            :is="agent.logo"
                            class="mt-0.5 size-4 shrink-0"
                            :class="agent.logoClass"
                        />
                        <p>Here is your week, written in your voice.</p>
                    </div>

                    <div
                        v-if="showSchedule"
                        class="rounded-xl border border-border bg-background p-3"
                    >
                        <p class="mb-2 font-semibold text-primary-text">
                            {{ scheduleLabel }}
                        </p>
                        <ul class="space-y-1.5">
                            <li
                                v-for="post in shownPosts"
                                :key="post.title"
                                class="landing-pop flex items-center gap-2"
                            >
                                <IconCircleCheckFilled
                                    class="size-3.5 shrink-0 text-primary-text"
                                />
                                <PlatformBrandIcon
                                    :platform="post.platform"
                                    colored
                                    class="size-3.5 shrink-0"
                                />
                                <span class="shrink-0 font-semibold">{{
                                    post.time
                                }}</span>
                                <span class="truncate text-muted-foreground">{{
                                    post.title
                                }}</span>
                            </li>
                        </ul>
                    </div>

                    <div v-if="done" class="landing-pop">
                        <p class="font-semibold">Week scheduled.</p>
                        <p class="text-muted-foreground">{{ DEMO_DONE }}</p>
                    </div>
                </div>

                <div class="p-4">
                    <div
                        class="rounded-2xl border border-border bg-background px-3.5 pt-3 pb-2.5"
                    >
                        <p
                            v-if="isTyping"
                            class="min-h-10 text-[0.82rem] leading-relaxed"
                        >
                            {{ composerText
                            }}<span class="landing-caret" aria-hidden="true"
                                >|</span
                            >
                        </p>
                        <p
                            v-else
                            class="min-h-10 text-[0.82rem] text-muted-foreground"
                        >
                            {{ composerPlaceholder }}
                        </p>
                        <div class="flex items-center justify-between">
                            <IconPlus class="size-4 text-muted-foreground" />
                            <span
                                class="flex size-7 items-center justify-center rounded-full bg-primary-strong text-primary-strong-foreground"
                            >
                                <IconArrowUp class="size-4" />
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PostSensei, as the AI sees it through MCP -->
            <div class="hidden min-h-0 flex-col bg-muted/60 lg:flex">
                <div
                    class="flex h-10 items-center gap-2 border-b border-border px-3 text-xs text-muted-foreground"
                >
                    <IconRefresh class="size-3.5" />
                    <span
                        class="flex flex-1 items-center gap-1.5 rounded-lg bg-card px-2.5 py-1"
                    >
                        <IconLock class="size-3" />
                        postsensei.app/schedule
                        <span
                            class="ml-auto flex items-center gap-1 rounded-full bg-primary-subtle px-2 py-px text-[0.68rem] font-semibold text-primary-text"
                        >
                            <span
                                class="size-1.5 rounded-full bg-primary-text"
                            />
                            MCP
                        </span>
                    </span>
                </div>

                <div class="flex min-h-0 flex-1">
                    <div
                        class="flex w-12 flex-col items-center gap-3 border-r border-border bg-sidebar py-3 text-muted-foreground"
                    >
                        <AppLogo variant="mark" class="text-lg" />
                        <span
                            class="flex size-7 items-center justify-center rounded-lg bg-primary text-primary-strong"
                        >
                            <IconPlus class="size-4" />
                        </span>
                        <component
                            :is="icon"
                            v-for="(icon, index) in RAIL_ICONS"
                            :key="`top-${index}`"
                            class="size-4"
                        />
                        <span
                            class="flex size-7 items-center justify-center rounded-lg bg-sidebar-accent text-foreground"
                        >
                            <IconCalendarEvent class="size-4" />
                        </span>
                        <component
                            :is="icon"
                            v-for="(icon, index) in RAIL_ICONS_AFTER"
                            :key="`bottom-${index}`"
                            class="size-4"
                        />
                        <span class="my-1 h-px w-6 bg-border" />
                        <span
                            v-for="channel in RAIL_CHANNELS"
                            :key="channel"
                            class="relative flex size-6 items-center justify-center rounded-full bg-landing-sand text-[0.6rem] font-bold text-foreground"
                        >
                            Y
                            <span
                                class="absolute -right-1 -bottom-1 flex size-3.5 items-center justify-center rounded-full bg-card ring-1 ring-border"
                            >
                                <PlatformBrandIcon
                                    :platform="channel"
                                    colored
                                    class="size-2.5"
                                />
                            </span>
                        </span>
                    </div>

                    <div class="relative flex min-h-0 flex-1 flex-col p-4">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="flex size-8 items-center justify-center rounded-lg border border-border bg-card"
                            >
                                <IconCalendarEvent class="size-4" />
                            </span>
                            <p class="text-base font-bold">Publish</p>
                            <span
                                class="ml-auto flex items-center gap-1 rounded-full bg-primary px-3 py-1 text-xs font-medium text-primary-strong"
                            >
                                <IconPlus class="size-3.5" />
                                New post
                            </span>
                        </div>
                        <p class="mt-3 text-xs font-semibold">Next week</p>

                        <div
                            class="mt-2 grid flex-1 grid-cols-[2.6rem_1fr] overflow-hidden rounded-xl border border-border bg-card"
                        >
                            <div
                                class="grid grid-rows-[1.9rem_repeat(3,1fr)] border-r border-border text-[0.62rem] text-muted-foreground"
                            >
                                <span />
                                <span
                                    v-for="slot in DEMO_SLOTS"
                                    :key="slot"
                                    class="border-t border-border px-1 pt-1"
                                    >{{ slot }}</span
                                >
                            </div>
                            <div class="grid grid-rows-[1.9rem_1fr]">
                                <div
                                    class="grid grid-cols-7 text-center text-[0.68rem] font-medium text-muted-foreground"
                                >
                                    <span
                                        v-for="weekday in DEMO_WEEKDAYS"
                                        :key="weekday"
                                        class="border-l border-border py-1.5 first:border-l-0"
                                        >{{ weekday }}</span
                                    >
                                </div>
                                <div
                                    class="relative grid grid-cols-7 grid-rows-3 border-t border-border"
                                >
                                    <span
                                        v-for="cell in 21"
                                        :key="cell"
                                        class="border-b border-l border-border/70"
                                    />
                                    <div
                                        class="absolute inset-0 grid grid-cols-7 grid-rows-3 gap-0 p-1"
                                    >
                                        <span
                                            v-for="(post, index) in shownPosts"
                                            :key="post.title"
                                            class="landing-drop m-0.5 flex h-7 items-center gap-1 self-start rounded-lg border bg-card px-1.5 text-[0.66rem] font-medium text-muted-foreground shadow-sm transition-[box-shadow,border-color] duration-500"
                                            :class="chipClass(index)"
                                            :style="chipStyle(post)"
                                        >
                                            <PlatformBrandIcon
                                                :platform="post.platform"
                                                colored
                                                class="size-3.5 shrink-0"
                                            />
                                            {{ chipTime(post) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="done"
                            class="landing-pop absolute right-6 bottom-6 flex items-center gap-2 rounded-xl border border-border bg-card px-3.5 py-2.5 text-xs font-medium shadow-md"
                        >
                            <IconCircleCheckFilled
                                class="size-4 text-primary-text"
                            />
                            5 posts scheduled
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </figure>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .landing-pop {
        animation: landing-pop 360ms cubic-bezier(0.2, 0.8, 0.2, 1) both;
    }

    .landing-drop {
        animation: landing-drop 520ms cubic-bezier(0.2, 0.9, 0.25, 1.2) both;
    }

    .landing-caret {
        animation: landing-caret 900ms steps(1) infinite;
    }
}

@keyframes landing-pop {
    from {
        opacity: 0;
        transform: translateY(6px);
    }

    to {
        opacity: 1;
        transform: none;
    }
}

@keyframes landing-drop {
    from {
        opacity: 0;
        transform: translateY(-10px) scale(0.9);
    }

    to {
        opacity: 1;
        transform: none;
    }
}

@keyframes landing-caret {
    50% {
        opacity: 0;
    }
}
</style>
