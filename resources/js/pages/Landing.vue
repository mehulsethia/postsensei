<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import LandingAssistant from '@/components/landing/LandingAssistant.vue';
import LandingAudiences from '@/components/landing/LandingAudiences.vue';
import LandingBrandBrain from '@/components/landing/LandingBrandBrain.vue';
import LandingCreate from '@/components/landing/LandingCreate.vue';
import LandingFaq from '@/components/landing/LandingFaq.vue';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingHeader from '@/components/landing/LandingHeader.vue';
import LandingHero from '@/components/landing/LandingHero.vue';
import LandingNetworks from '@/components/landing/LandingNetworks.vue';
import LandingPublish from '@/components/landing/LandingPublish.vue';

/** The public landing page at `/`, for guests (English only, DECISIONS.md 017). */
defineProps<{
    sourceCodeUrl: string;
    docsUrl: string;
    privacyUrl: string;
    termsUrl: string;
}>();
</script>

<template>
    <div
        class="min-h-screen bg-background text-foreground antialiased"
        data-testid="landing-page"
    >
        <Head title="Run your personal brand on autopilot">
            <meta
                name="description"
                content="PostSensei learns your voice, stories and facts. Your AI writes from them, schedules across 13 networks and tells you what worked."
            />
        </Head>

        <LandingHeader />

        <main>
            <LandingHero />
            <LandingNetworks />
            <LandingAudiences />
            <LandingBrandBrain />
            <LandingCreate />
            <LandingPublish />
            <LandingAssistant />
            <LandingFaq />
        </main>

        <LandingFooter
            :source-code-url="sourceCodeUrl"
            :docs-url="docsUrl"
            :privacy-url="privacyUrl"
            :terms-url="termsUrl"
        />
    </div>
</template>
