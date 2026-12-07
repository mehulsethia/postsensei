import '@/echo';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { i18nVue } from 'laravel-vue-i18n';
import { ConfigProvider } from 'reka-ui';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';

import CookieConsentBanner from '@/components/CookieConsentBanner.vue';
import { initializeDataLayer } from '@/datalayer';
import { bootLocale, i18nConfig, syncLocale, textDirection } from '@/language';
import { listenForAiKeyProblems } from '@/lib/aiKeys';
import { syncContentTypeMediaRules } from '@/lib/contentTypeMediaRules';
import { bootCookieConsent, whenConsented } from '@/lib/cookieConsent';
import { trackInAppPushes } from '@/lib/inAppHistory';
import { syncSupportChat } from '@/lib/supportChat';
import { loadTagManager } from '@/lib/tagManager';
import {
    capturePageview,
    initializePostHog,
    postHogConfigured,
    syncPostHogContext,
} from '@/posthog';
import { syncPreferences } from '@/preferences';
import type { Auth } from '@/types';

const appName = import.meta.env.VITE_APP_NAME || 'PostSensei';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const locale = bootLocale(props.initialPage.props);
        syncPreferences(props.initialPage.props);

        const auth = props.initialPage.props.auth as Auth | undefined;
        const flash = props.initialPage.props.flash as
            | { conversion_event?: string; [key: string]: unknown }
            | undefined;

        initializeDataLayer(
            auth,
            flash,
            props.initialPage.props.applicationUrl as string,
            props.initialPage.props.env as string,
        );

        // PostHog and Google Tag Manager start only once the visitor granted their
        // cookies (the banner, `lib/cookieConsent.ts`): at boot when already granted,
        // else when granted. PostHog then identifies, sets the account and workspace
        // groups and captures the page, again on every Inertia navigation below.
        let currentPage = props.initialPage;

        bootCookieConsent(postHogConfigured);
        whenConsented('analytics', () => {
            initializePostHog();
            syncPostHogContext(currentPage);
            capturePageview();
        });
        whenConsented('marketing', loadTagManager);
        syncContentTypeMediaRules(props.initialPage);
        syncSupportChat(props.initialPage);

        // `success`, not `navigate`: switching language answers with `back()`,
        // which keeps the same URL, so Inertia updates the props without
        // reporting a navigation.
        router.on('success', (event) => {
            syncLocale(event.detail.page.props);
            syncPreferences(event.detail.page.props);
        });

        trackInAppPushes();
        listenForAiKeyProblems();

        router.on('navigate', (event) => {
            currentPage = event.detail.page;
            syncPostHogContext(event.detail.page);
            syncContentTypeMediaRules(event.detail.page);
            capturePageview();
            syncSupportChat(event.detail.page);
        });

        let mounted = false;

        const app = createApp({
            render: () =>
                h(ConfigProvider, { dir: textDirection.value }, () => [
                    h(App, props),
                    h(CookieConsentBanner),
                ]),
        });

        app.use(i18nVue, {
            ...i18nConfig(locale),
            onLoad: () => {
                if (mounted) {
                    return;
                }

                mounted = true;
                app.mount(el);
            },
        }).use(plugin);
    },
    progress: {
        color: '#4B5563',
    },
});
