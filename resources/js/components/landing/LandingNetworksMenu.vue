<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { IconArrowRight } from '@tabler/icons-vue';

import NetworkTile from '@/components/landing/networks/NetworkTile.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import {
    NavigationMenu,
    NavigationMenuContent,
    NavigationMenuItem,
    NavigationMenuLink,
    NavigationMenuList,
    NavigationMenuTrigger,
} from '@/components/ui/navigation-menu';
import { MARKETING_NETWORKS, type MarketingNetwork } from '@/lib/networks';
import { show as networkShow, index as networksIndex } from '@/routes/networks';

/** The header's "Social Networks" menu: every network page, and a way to all of them. */
const PROMO_NETWORKS = MARKETING_NETWORKS.slice(0, 4);

const networkHref = (network: MarketingNetwork): string =>
    networkShow.url(network.slug);

const networkTestId = (network: MarketingNetwork): string =>
    `landing-networks-menu-${network.slug}`;
</script>

<template>
    <NavigationMenu :viewport="false">
        <NavigationMenuList>
            <NavigationMenuItem>
                <NavigationMenuTrigger
                    class="h-8 bg-transparent px-2 font-normal text-muted-foreground hover:bg-transparent hover:text-foreground focus:bg-transparent data-[state=open]:bg-transparent data-[state=open]:text-foreground data-[state=open]:hover:bg-transparent"
                    data-testid="landing-networks-menu"
                    >Social Networks</NavigationMenuTrigger
                >
                <NavigationMenuContent
                    class="left-1/2! w-[64rem]! max-w-[calc(100vw-2rem)] -translate-x-1/2 rounded-2xl! p-3!"
                    data-testid="landing-networks-menu-content"
                >
                    <div class="grid gap-3 md:grid-cols-[1fr_15rem]">
                        <ul class="grid gap-0.5 sm:grid-cols-2 lg:grid-cols-3">
                            <li
                                v-for="network in MARKETING_NETWORKS"
                                :key="network.slug"
                            >
                                <NavigationMenuLink as-child>
                                    <Link
                                        :href="networkHref(network)"
                                        class="flex-row! items-center gap-3 rounded-xl! p-2.5!"
                                        :data-testid="networkTestId(network)"
                                    >
                                        <NetworkTile
                                            :platform="network.platform"
                                            class="size-10"
                                        />
                                        <span class="min-w-0">
                                            <span
                                                class="block font-medium text-foreground"
                                                >{{ network.name }}</span
                                            >
                                            <span
                                                class="block text-xs text-muted-foreground"
                                                >{{ network.tagline }}</span
                                            >
                                        </span>
                                    </Link>
                                </NavigationMenuLink>
                            </li>
                        </ul>
                        <NavigationMenuLink as-child>
                            <Link
                                :href="networksIndex()"
                                class="justify-end rounded-xl! bg-landing-lime p-5!"
                                data-testid="landing-networks-menu-all"
                            >
                                <span class="flex gap-1.5" aria-hidden="true">
                                    <span
                                        v-for="network in PROMO_NETWORKS"
                                        :key="network.slug"
                                        class="flex size-8 items-center justify-center rounded-lg bg-card"
                                    >
                                        <PlatformBrandIcon
                                            :platform="network.platform"
                                            colored
                                            class="size-4"
                                        />
                                    </span>
                                </span>
                                <span
                                    class="mt-4 block font-semibold text-foreground"
                                    >Every network, one calendar</span
                                >
                                <span
                                    class="block leading-relaxed text-muted-foreground"
                                    >Write once, in your voice, and publish to
                                    each network in its own format.</span
                                >
                                <span
                                    class="mt-3 flex items-center gap-1 font-medium text-primary-text"
                                    >See every network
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
