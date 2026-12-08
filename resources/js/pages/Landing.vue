<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import LandingAssistant from '@/components/landing/LandingAssistant.vue';
import LandingAudiences from '@/components/landing/LandingAudiences.vue';
import LandingDetails from '@/components/landing/LandingDetails.vue';
import LandingFaq from '@/components/landing/LandingFaq.vue';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingHeader from '@/components/landing/LandingHeader.vue';
import LandingHero from '@/components/landing/LandingHero.vue';
import LandingStory from '@/components/landing/LandingStory.vue';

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
            <LandingStory />
            <LandingDetails />
            <LandingAudiences />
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
