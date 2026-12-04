<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import Github from '@thesvg/vue/github';
import Google from '@thesvg/vue/google';
import { computed } from 'vue';

import { Button } from '@/components/ui/button';
import { useSocialSignupQuery } from '@/composables/useSocialSignupQuery';
import { redirect as githubRedirect } from '@/routes/auth/github';
import { redirect as googleRedirect } from '@/routes/auth/google';

const props = withDefaults(
    defineProps<{
        mode: 'login' | 'signup';
        hideDivider?: boolean;
        invite?: string | null;
    }>(),
    { hideDivider: false },
);

const page = usePage();
const googleEnabled = computed(() => Boolean(page.props.googleAuthEnabled));
const githubEnabled = computed(() => Boolean(page.props.githubAuthEnabled));
const hasSocial = computed(() => googleEnabled.value || githubEnabled.value);

const query = useSocialSignupQuery(() => props.invite);

const googleUrl = computed(() => googleRedirect.url({ query: query.value }));
const githubUrl = computed(() => githubRedirect.url({ query: query.value }));
</script>

<template>
    <template v-if="hasSocial">
        <div class="flex flex-col gap-2">
            <Button
                v-if="googleEnabled"
                data-testid="social-login-google"
                variant="outline"
                class="w-full bg-card"
                as="a"
                :href="googleUrl"
            >
                <Google aria-hidden="true" class="size-4" />
                {{
                    mode === 'login'
                        ? $t('auth.google_login')
                        : $t('auth.google_signup')
                }}
            </Button>

            <Button
                v-if="githubEnabled"
                data-testid="social-login-github"
                variant="outline"
                class="w-full bg-card"
                as="a"
                :href="githubUrl"
            >
                <Github
                    aria-hidden="true"
                    class="size-4 text-foreground [&_path]:fill-current"
                />
                {{
                    mode === 'login'
                        ? $t('auth.github_login')
                        : $t('auth.github_signup')
                }}
            </Button>
        </div>

        <div
            v-if="!hideDivider"
            class="flex items-center gap-3 text-sm text-muted-foreground"
        >
            <span class="h-px flex-1 bg-border-strong" />
            {{ $t('auth.or_continue_with') }}
            <span class="h-px flex-1 bg-border-strong" />
        </div>
    </template>
</template>
