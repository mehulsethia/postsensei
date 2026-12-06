<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { login } from '@/routes';

/**
 * The founder emails' unsubscribe page (English only, like the emails). Opening it
 * only asks; the button turns the "Tips from the founder" switch off.
 */
const props = defineProps<{
    email: string;
    unsubscribed: boolean;
    unsubscribeUrl: string;
}>();

const isSubmitting = ref(false);

const description = computed((): string => {
    if (props.unsubscribed) {
        return `${props.email} won't get tips from the founder any more. Emails about your posts and your account still arrive.`;
    }

    return `Stop the occasional tips from PostSensei's founder at ${props.email}. Emails about your posts and your account still arrive.`;
});

const title = computed((): string => {
    if (props.unsubscribed) {
        return "You're unsubscribed";
    }

    return 'Unsubscribe from tips';
});

const unsubscribe = (): void => {
    router.post(
        props.unsubscribeUrl,
        {},
        {
            onStart: () => {
                isSubmitting.value = true;
            },
            onFinish: () => {
                isSubmitting.value = false;
            },
        },
    );
};
</script>

<template>
    <AuthLayout :title="title" :description="description">
        <Head :title="title" />

        <div class="flex flex-col gap-6">
            <Button
                v-if="!unsubscribed"
                class="w-full"
                :loading="isSubmitting"
                data-testid="unsubscribe-button"
                @click="unsubscribe"
            >
                Unsubscribe
            </Button>

            <Button v-else as-child variant="outline" class="w-full">
                <Link :href="login()" data-testid="unsubscribe-done">
                    Go to PostSensei
                </Link>
            </Button>
        </div>
    </AuthLayout>
</template>
