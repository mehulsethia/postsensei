<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { IconCircleCheck, IconPointFilled } from '@tabler/icons-vue';
import { computed } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import LanguageSelect from '@/components/LanguageSelect.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { useGuestLocale } from '@/composables/useGuestLocale';
import type { Auth } from '@/types';

const widthClass = {
    sm: 'max-w-[360px]',
    md: 'max-w-xl',
} as const;

withDefaults(
    defineProps<{
        title?: string;
        description?: string;
        status?: string;
        panel?: boolean;
        width?: keyof typeof widthClass;
    }>(),
    {
        title: undefined,
        description: undefined,
        status: undefined,
        panel: false,
        width: 'sm',
    },
);

const page = usePage();

const isGuest = computed(() => !(page.props.auth as Auth).user);
const { locale, languages } = useGuestLocale();

/** What the product does, in the brand panel. Keys under `auth.brand_panel.points`. */
const BRAND_POINTS = ['brain', 'drafts', 'approval'] as const;

const pointKey = (point: (typeof BRAND_POINTS)[number]): string =>
    `auth.brand_panel.points.${point}`;
</script>

<template>
    <div
        :class="[
            'grid min-h-svh grid-cols-1 bg-muted',
            panel ? 'lg:grid-cols-2' : '',
        ]"
    >
        <div
            class="relative flex min-h-svh min-w-0 flex-col items-center px-4 pt-16 pb-8 sm:px-8 sm:py-16"
        >
            <div class="absolute end-4 top-4 sm:end-6 sm:top-6">
                <LanguageSelect
                    v-if="isGuest"
                    v-model="locale"
                    :languages="languages"
                    :label="$t('settings.preferences.language.heading')"
                    testid="language-picker"
                    trigger-class="bg-card"
                />
            </div>

            <div
                :class="[
                    'my-auto flex w-full flex-col gap-6',
                    widthClass[width],
                ]"
                data-testid="auth-content"
            >
                <div class="flex flex-col items-center gap-4 text-center">
                    <AppLogo
                        class="motion-auth-logo text-[28px]"
                        data-testid="auth-logo"
                    />
                    <div
                        v-if="title || description"
                        class="flex flex-col gap-1"
                    >
                        <h1
                            v-if="title"
                            class="font-heading text-xl font-medium tracking-tight text-balance text-foreground"
                            data-testid="auth-title"
                        >
                            {{ title }}
                        </h1>
                        <p
                            v-if="description"
                            class="text-sm text-balance text-muted-foreground"
                        >
                            {{ description }}
                        </p>
                    </div>
                </div>

                <Alert
                    v-if="status"
                    class="[&>svg]:text-success-text"
                    data-testid="auth-status"
                >
                    <IconCircleCheck />
                    <AlertDescription>{{ status }}</AlertDescription>
                </Alert>

                <slot />
            </div>

            <div
                v-if="$slots.footer"
                class="w-full max-w-sm pt-8 sm:absolute sm:inset-x-0 sm:bottom-6 sm:mx-auto sm:pt-0"
                data-testid="auth-footer"
            >
                <slot name="footer" />
            </div>
        </div>

        <div
            v-if="panel"
            class="hidden p-8 ps-0 lg:sticky lg:top-0 lg:block lg:h-svh lg:self-start"
        >
            <div
                class="relative flex h-full flex-col justify-between overflow-hidden rounded-[12px] bg-primary px-12 py-14 text-primary-foreground xl:px-16"
                data-testid="auth-brand-panel"
            >
                <AppLogo variant="mark" class="motion-auth-fade text-[44px]" />

                <div class="flex flex-col gap-10">
                    <h2
                        class="motion-auth-reveal max-w-xl font-heading text-[clamp(36px,4.2vw,64px)] leading-[1.04] font-bold tracking-[-0.035em] text-balance"
                    >
                        {{ $t('auth.brand_panel.heading') }}
                    </h2>

                    <ul
                        class="motion-auth-fade flex max-w-md flex-col gap-4 text-lg leading-snug"
                        data-testid="auth-brand-points"
                    >
                        <li
                            v-for="point in BRAND_POINTS"
                            :key="point"
                            class="flex items-start gap-3"
                        >
                            <IconPointFilled class="mt-1 size-4 shrink-0" />
                            {{ $t(pointKey(point)) }}
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>
