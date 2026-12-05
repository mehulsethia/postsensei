<script setup lang="ts">
import {
    IconCheck,
    IconHeart,
    IconMessage2,
    IconNote,
    IconX,
} from '@tabler/icons-vue';

import AgentPromptCopy from '@/components/landing/agents/AgentPromptCopy.vue';
import LandingFeature from '@/components/landing/LandingFeature.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import {
    AGENT_APPROVALS,
    AGENT_SECTIONS,
    AGENT_TOP_POSTS,
    type MarketingAgent,
} from '@/lib/agents';
import {
    COMPOSER_SOURCE,
    COMPOSER_VERSIONS,
    DEMO_POSTS,
    INSIGHT_STATS,
} from '@/lib/landing';

/**
 * What to ask the agent, four times over, each beside a mock of what PostSensei shows: the
 * insights it reads, the week it fills, the versions it writes and the posts waiting for
 * approval. The mocks hold sample content only.
 */
defineProps<{
    agent: MarketingAgent;
}>();

const notesLabel = (count: number): string => `${count} notes`;
</script>

<template>
    <section aria-label="What it does" data-testid="agent-sections">
        <LandingFeature tint="bg-landing-sky">
            <template #visual>
                <div
                    class="w-full max-w-md rounded-[1.25rem] border border-border bg-card p-5 shadow-lg"
                    aria-hidden="true"
                >
                    <p class="text-xs font-semibold text-muted-foreground">
                        Last 30 days
                    </p>
                    <div class="mt-3 grid grid-cols-3 gap-2">
                        <div
                            v-for="stat in INSIGHT_STATS"
                            :key="stat.label"
                            class="rounded-xl border border-border p-3"
                        >
                            <p class="text-[0.7rem] text-muted-foreground">
                                {{ stat.label }}
                            </p>
                            <p class="mt-1 text-lg font-bold">
                                {{ stat.value }}
                            </p>
                            <p
                                class="text-[0.7rem] font-semibold text-primary-text"
                            >
                                {{ stat.change }}
                            </p>
                        </div>
                    </div>
                    <p class="mt-5 text-xs font-semibold text-muted-foreground">
                        Top posts
                    </p>
                    <ul class="mt-2 space-y-2">
                        <li
                            v-for="post in AGENT_TOP_POSTS"
                            :key="post.text"
                            class="flex items-center gap-2.5 rounded-xl border border-border px-3 py-2.5 text-sm"
                        >
                            <PlatformBrandIcon
                                :platform="post.platform"
                                colored
                                class="size-4 shrink-0"
                            />
                            <span class="min-w-0 flex-1 truncate">{{
                                post.text
                            }}</span>
                            <span
                                class="flex shrink-0 items-center gap-1 text-xs text-muted-foreground"
                            >
                                <IconHeart class="size-3.5" />
                                {{ post.reactions }}
                            </span>
                        </li>
                    </ul>
                </div>
            </template>
            <AgentPromptCopy
                :agent="agent"
                :section="AGENT_SECTIONS.insights"
            />
        </LandingFeature>

        <LandingFeature tint="bg-landing-lime" reverse>
            <template #visual>
                <div
                    class="w-full max-w-md rounded-[1.25rem] border border-border bg-card p-5 shadow-lg"
                    aria-hidden="true"
                >
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-bold">Next week</p>
                        <span
                            class="rounded-full bg-primary-subtle px-2.5 py-0.5 text-xs font-semibold text-primary-text"
                            >Queue</span
                        >
                    </div>
                    <ul class="mt-4 space-y-2">
                        <li
                            v-for="post in DEMO_POSTS"
                            :key="post.title"
                            class="flex items-center gap-2.5 rounded-xl border border-border px-3 py-2.5 text-sm"
                        >
                            <PlatformBrandIcon
                                :platform="post.platform"
                                colored
                                class="size-4 shrink-0"
                            />
                            <span class="w-20 shrink-0 font-semibold">{{
                                post.time
                            }}</span>
                            <span
                                class="min-w-0 flex-1 truncate text-muted-foreground"
                                >{{ post.title }}</span
                            >
                        </li>
                    </ul>
                </div>
            </template>
            <AgentPromptCopy :agent="agent" :section="AGENT_SECTIONS.plan" />
        </LandingFeature>

        <LandingFeature tint="bg-landing-sand">
            <template #visual>
                <div class="w-full max-w-md space-y-3" aria-hidden="true">
                    <p
                        class="rounded-2xl rounded-br-md bg-primary-strong px-4 py-3 text-sm leading-relaxed text-primary-strong-foreground"
                    >
                        {{ COMPOSER_SOURCE }}
                    </p>
                    <div
                        v-for="version in COMPOSER_VERSIONS"
                        :key="version.label"
                        class="rounded-[1.1rem] border border-border bg-card p-4 shadow-md"
                    >
                        <p
                            class="flex items-center gap-2 text-xs font-semibold text-muted-foreground"
                        >
                            <PlatformBrandIcon
                                :platform="version.platform"
                                colored
                                class="size-4"
                            />
                            {{ version.label }}
                        </p>
                        <p class="mt-2 text-sm leading-relaxed">
                            {{ version.text }}
                        </p>
                    </div>
                </div>
            </template>
            <AgentPromptCopy :agent="agent" :section="AGENT_SECTIONS.voice" />
        </LandingFeature>

        <LandingFeature tint="bg-landing-sage" reverse>
            <template #visual>
                <div class="w-full max-w-md space-y-3" aria-hidden="true">
                    <p class="flex items-center gap-2 text-sm font-semibold">
                        Approvals
                        <span
                            class="rounded-full bg-card px-2 py-0.5 text-xs"
                            >{{ AGENT_APPROVALS.length }}</span
                        >
                    </p>
                    <div
                        v-for="item in AGENT_APPROVALS"
                        :key="item.text"
                        class="rounded-[1.1rem] border border-border bg-card p-4 shadow-md"
                    >
                        <p
                            class="flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <PlatformBrandIcon
                                :platform="item.platform"
                                colored
                                class="size-4"
                            />
                            {{ item.when }}
                            <span class="ml-auto flex items-center gap-1">
                                <IconNote class="size-3.5" />
                                {{ notesLabel(item.notes) }}
                            </span>
                        </p>
                        <p class="mt-2 text-sm leading-relaxed">
                            {{ item.text }}
                        </p>
                        <div class="mt-3 flex items-center gap-2">
                            <span
                                class="flex items-center gap-1 text-xs text-muted-foreground"
                            >
                                <IconMessage2 class="size-3.5" />
                                {{ item.author }}
                            </span>
                            <span
                                class="ml-auto flex items-center gap-1 rounded-lg border border-border px-2.5 py-1 text-xs font-medium"
                            >
                                <IconX class="size-3.5" />
                                Reject
                            </span>
                            <span
                                class="flex items-center gap-1 rounded-lg bg-primary px-2.5 py-1 text-xs font-medium text-primary-strong"
                            >
                                <IconCheck class="size-3.5" />
                                Approve
                            </span>
                        </div>
                    </div>
                </div>
            </template>
            <AgentPromptCopy
                :agent="agent"
                :section="AGENT_SECTIONS.approvals"
            />
        </LandingFeature>
    </section>
</template>
