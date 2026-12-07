<script setup lang="ts">
import { IconCookie } from '@tabler/icons-vue';
import { computed, ref, watch } from 'vue';

import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import {
    analyticsCategoryAvailable,
    closeConsentSettings,
    consent,
    consentNeeded,
    consentSettingsOpen,
    cookiePolicyUrl,
    marketingAvailable,
    saveConsent,
} from '@/lib/cookieConsent';

/**
 * Asks before analytics (PostHog) and marketing (Google Tag Manager) cookies are set
 * (`lib/cookieConsent.ts`). It shows until the visitor answers, and again from "Cookie
 * settings"; it never shows where neither is configured. Reject and Accept weigh the same.
 */
const customizing = ref(false);
const analytics = ref(false);
const marketing = ref(false);

const visible = computed((): boolean => {
    if (!consentNeeded.value) {
        return false;
    }

    if (consentSettingsOpen.value) {
        return true;
    }

    return consent.value === null;
});

const showsAnalytics = computed(() => analyticsCategoryAvailable());
const showsMarketing = computed(() => marketingAvailable());
const policyUrl = computed(() => cookiePolicyUrl());

/** Reopened from "Cookie settings": start on the switches, set to the stored answer. */
watch(consentSettingsOpen, (open) => {
    if (!open) {
        return;
    }

    analytics.value = consent.value?.analytics === true;
    marketing.value = consent.value?.marketing === true;
    customizing.value = true;
});

const acceptAll = (): void => {
    saveConsent({ analytics: true, marketing: true });
    customizing.value = false;
};

const rejectAll = (): void => {
    saveConsent({ analytics: false, marketing: false });
    customizing.value = false;
};

const customize = (): void => {
    analytics.value = consent.value?.analytics === true;
    marketing.value = consent.value?.marketing === true;
    customizing.value = true;
};

const saveChoices = (): void => {
    saveConsent({ analytics: analytics.value, marketing: marketing.value });
    customizing.value = false;
};

const setAnalytics = (value: boolean): void => {
    analytics.value = value;
};

const setMarketing = (value: boolean): void => {
    marketing.value = value;
};

/** Closing the reopened settings keeps the answer already given. */
const close = (): void => {
    customizing.value = false;
    closeConsentSettings();
};

const showsClose = computed((): boolean => consent.value !== null);
</script>

<template>
    <section
        v-if="visible"
        role="region"
        :aria-label="$t('cookie_consent.title')"
        class="fixed start-3 end-3 bottom-3 z-50 rounded-2xl border border-border bg-card p-4 text-card-foreground shadow-lg sm:start-4 sm:end-auto sm:bottom-4 sm:w-[26rem]"
        data-testid="cookie-consent"
    >
        <div class="flex items-start gap-3">
            <IconCookie
                class="mt-0.5 size-5 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
            <div class="min-w-0 flex-1">
                <p class="text-sm font-emphasis text-foreground">
                    {{ $t('cookie_consent.title') }}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ $t('cookie_consent.body') }}
                    <a
                        v-if="policyUrl"
                        :href="policyUrl"
                        class="font-medium text-primary-text underline-offset-4 hover:underline"
                        data-testid="cookie-consent-policy"
                    >
                        {{ $t('cookie_consent.policy') }}
                    </a>
                </p>
            </div>
        </div>

        <div
            v-if="customizing"
            class="mt-4 flex flex-col gap-3 border-t border-border pt-4"
            data-testid="cookie-consent-categories"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-emphasis text-foreground">
                        {{ $t('cookie_consent.necessary.title') }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ $t('cookie_consent.necessary.description') }}
                    </p>
                </div>
                <span class="shrink-0 text-xs text-muted-foreground">
                    {{ $t('cookie_consent.always_on') }}
                </span>
            </div>
            <label
                v-if="showsAnalytics"
                class="flex items-start justify-between gap-3"
            >
                <span>
                    <span class="block text-sm font-emphasis text-foreground">
                        {{ $t('cookie_consent.analytics.title') }}
                    </span>
                    <span class="block text-sm text-muted-foreground">
                        {{ $t('cookie_consent.analytics.description') }}
                    </span>
                </span>
                <Switch
                    :model-value="analytics"
                    class="shrink-0"
                    data-testid="cookie-consent-analytics"
                    @update:model-value="setAnalytics(Boolean($event))"
                />
            </label>
            <label
                v-if="showsMarketing"
                class="flex items-start justify-between gap-3"
            >
                <span>
                    <span class="block text-sm font-emphasis text-foreground">
                        {{ $t('cookie_consent.marketing.title') }}
                    </span>
                    <span class="block text-sm text-muted-foreground">
                        {{ $t('cookie_consent.marketing.description') }}
                    </span>
                </span>
                <Switch
                    :model-value="marketing"
                    class="shrink-0"
                    data-testid="cookie-consent-marketing"
                    @update:model-value="setMarketing(Boolean($event))"
                />
            </label>
        </div>

        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <template v-if="customizing">
                <Button
                    v-if="showsClose"
                    variant="ghost"
                    size="sm"
                    data-testid="cookie-consent-close"
                    @click="close"
                >
                    {{ $t('common.cancel') }}
                </Button>
                <Button
                    size="sm"
                    data-testid="cookie-consent-save"
                    @click="saveChoices"
                >
                    {{ $t('cookie_consent.save') }}
                </Button>
            </template>
            <template v-else>
                <Button
                    variant="ghost"
                    size="sm"
                    data-testid="cookie-consent-customize"
                    @click="customize"
                >
                    {{ $t('cookie_consent.customize') }}
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    data-testid="cookie-consent-reject"
                    @click="rejectAll"
                >
                    {{ $t('cookie_consent.reject_all') }}
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    data-testid="cookie-consent-accept"
                    @click="acceptAll"
                >
                    {{ $t('cookie_consent.accept_all') }}
                </Button>
            </template>
        </div>
    </section>
</template>
