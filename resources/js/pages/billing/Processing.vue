<script setup lang="ts">
import { Head, router, usePage, usePoll } from '@inertiajs/vue3';
import { IconAlertCircle, IconLoader2 } from '@tabler/icons-vue';
import { computed, onMounted, ref, watch } from 'vue';

import { Button } from '@/components/ui/button';
import AuthSplitLayout from '@/layouts/auth/AuthSplitLayout.vue';
import { index as billingIndex } from '@/routes/app/billing';
import { index as postsIndex } from '@/routes/app/posts';
import type { SharedData } from '@/types';

const props = defineProps<{
    ready: boolean;
    returnsToBilling: boolean;
    failed: boolean;
    retryUrl: string;
}>();

const page = usePage<SharedData>();

// Poll `auth` so `auth.plan` is set after the webhook writes plan_id. A failed checkout has
// nothing to wait for.
const { stop } = usePoll(2000, {
    only: ['ready', 'auth'],
});

const title = (t: (key: string) => string): string => {
    if (props.failed) {
        return t('billing.processing.failed_title');
    }

    return t('billing.processing.title');
};

const description = (t: (key: string) => string): string => {
    if (props.failed) {
        return t('billing.processing.failed_description');
    }

    return t('billing.processing.description');
};

const finishing = ref(false);

const purchaseReady = computed(
    (): boolean => props.ready && page.props.auth.plan !== null,
);

const goNext = (): void => {
    if (props.returnsToBilling) {
        router.visit(billingIndex.url(), { replace: true });

        return;
    }

    router.visit(postsIndex.url(), { replace: true });
};

// Card-required trials are already `subscribed()` (`trialing`) on first paint.
const completePurchase = (): void => {
    if (finishing.value) {
        return;
    }
    finishing.value = true;
    stop();
    goNext();
};

watch(purchaseReady, (ready) => {
    if (ready) {
        completePurchase();
    }
});

onMounted(() => {
    if (props.failed) {
        stop();

        return;
    }

    if (purchaseReady.value) {
        completePurchase();
    }
});
</script>

<template>
    <Head :title="$t('billing.processing.page_title')" />

    <AuthSplitLayout :title="title($t)" :description="description($t)">
        <div
            v-if="failed"
            class="flex flex-col items-center gap-5"
            data-testid="billing-processing-failed"
        >
            <IconAlertCircle
                class="size-7 text-destructive"
                aria-hidden="true"
            />
            <Button as-child class="w-full">
                <a :href="retryUrl" data-testid="billing-processing-retry">{{
                    $t('billing.processing.try_again')
                }}</a>
            </Button>
        </div>
        <div
            v-else
            class="flex justify-center"
            data-testid="billing-processing"
        >
            <IconLoader2
                class="size-6 animate-spin text-primary-strong motion-reduce:animate-none"
                aria-hidden="true"
            />
        </div>
    </AuthSplitLayout>
</template>
