<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { IconArrowRight } from '@tabler/icons-vue';
import Claude from '@thesvg/vue/claude';
import OpenaiChatgpt from '@thesvg/vue/openai-chatgpt';

import AgentLogoTile from '@/components/landing/agents/AgentLogoTile.vue';
import {
    NavigationMenu,
    NavigationMenuContent,
    NavigationMenuItem,
    NavigationMenuLink,
    NavigationMenuList,
    NavigationMenuTrigger,
} from '@/components/ui/navigation-menu';
import { MARKETING_AGENTS, type MarketingAgent } from '@/lib/agents';
import { show as agentShow, index as agentsIndex } from '@/routes/agents';

/** The header's "AI Agents" menu: every agent page, and a way to all of them. */
const agentHref = (agent: MarketingAgent): string => agentShow.url(agent.slug);

const agentTestId = (agent: MarketingAgent): string =>
    `landing-agents-menu-${agent.slug}`;
</script>

<template>
    <NavigationMenu :viewport="false">
        <NavigationMenuList>
            <NavigationMenuItem>
                <NavigationMenuTrigger
                    class="h-8 bg-transparent px-2 font-normal text-muted-foreground hover:bg-transparent hover:text-foreground focus:bg-transparent data-[state=open]:bg-transparent data-[state=open]:text-foreground data-[state=open]:hover:bg-transparent"
                    data-testid="landing-agents-menu"
                    >AI Agents</NavigationMenuTrigger
                >
                <NavigationMenuContent
                    class="left-1/2! w-[52rem]! max-w-[calc(100vw-2rem)] -translate-x-1/2 rounded-2xl! p-3!"
                    data-testid="landing-agents-menu-content"
                >
                    <div class="grid gap-3 md:grid-cols-[1fr_15rem]">
                        <ul class="grid gap-0.5 sm:grid-cols-2">
                            <li
                                v-for="agent in MARKETING_AGENTS"
                                :key="agent.slug"
                            >
                                <NavigationMenuLink as-child>
                                    <Link
                                        :href="agentHref(agent)"
                                        class="flex-row! items-center gap-3 rounded-xl! p-2.5!"
                                        :data-testid="agentTestId(agent)"
                                    >
                                        <AgentLogoTile
                                            :agent="agent"
                                            class="size-10"
                                        />
                                        <span class="min-w-0">
                                            <span
                                                class="block font-medium text-foreground"
                                                >{{ agent.name }}</span
                                            >
                                            <span
                                                class="block text-xs text-muted-foreground"
                                                >{{ agent.tagline }}</span
                                            >
                                        </span>
                                    </Link>
                                </NavigationMenuLink>
                            </li>
                        </ul>
                        <NavigationMenuLink as-child>
                            <Link
                                :href="agentsIndex()"
                                class="justify-end rounded-xl! bg-landing-lime p-5!"
                                data-testid="landing-agents-menu-all"
                            >
                                <span class="flex gap-1.5" aria-hidden="true">
                                    <span
                                        class="flex size-8 items-center justify-center rounded-lg bg-card"
                                    >
                                        <Claude class="size-4" />
                                    </span>
                                    <span
                                        class="flex size-8 items-center justify-center rounded-lg bg-card"
                                    >
                                        <OpenaiChatgpt class="size-4" />
                                    </span>
                                </span>
                                <span
                                    class="mt-4 block font-semibold text-foreground"
                                    >Bring your AI agent</span
                                >
                                <span
                                    class="block leading-relaxed text-muted-foreground"
                                    >Claude, ChatGPT and the agents here plan
                                    and post through PostSensei over MCP.</span
                                >
                                <span
                                    class="mt-3 flex items-center gap-1 font-medium text-primary-text"
                                    >See every AI agent
                                    <IconArrowRight class="size-4" />
                                </span>
                            </Link>
                        </NavigationMenuLink>
                    </div>
                </NavigationMenuContent>
            </NavigationMenuItem>
        </NavigationMenuList>
    </NavigationMenu>
</template>
