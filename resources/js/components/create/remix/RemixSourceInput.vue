<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import {
    IconAlertTriangle,
    IconClipboardText,
    IconLink,
    IconPhoto,
} from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { httpErrorMessage } from '@/lib/brandBrain';
import { blank, filled } from '@/lib/helpers';
import { screenshot, source } from '@/routes/app/create/remix';
import type { Option } from '@/types/brand-brain';
import type { ReadSourceResponse, SourceNetwork } from '@/types/remix';

/**
 * The three ways in: a link (read with its media), pasted text, or a screenshot read by AI.
 * Each one emits the same source post, so the rest of the page never knows which was used.
 */
const props = defineProps<{
    networks: Option<SourceNetwork>[];
    disabled: boolean;
}>();

const emit = defineEmits<{
    read: [value: ReadSourceResponse];
}>();

const linkHttp = useHttp({ url: '' });
const screenshotHttp = useHttp({ screenshot: null as File | null });
const error = ref<string | null>(null);
const pasted = ref({
    network: 'manual' as SourceNetwork,
    author_name: '',
    text: '',
});

const pastedNetworks = computed(() =>
    props.networks.filter((network) => network.value !== 'web'),
);

const linkError = computed((): string | null => {
    if (filled(linkHttp.errors.url)) {
        return linkHttp.errors.url;
    }

    return error.value;
});

const screenshotError = computed((): string | null => {
    if (filled(screenshotHttp.errors.screenshot)) {
        return screenshotHttp.errors.screenshot;
    }

    return error.value;
});

const readDisabled = computed((): boolean => {
    if (props.disabled) {
        return true;
    }

    return blank(linkHttp.url);
});

const pasteDisabled = computed((): boolean => {
    if (props.disabled) {
        return true;
    }

    return pasted.value.text.trim().length < 3;
});

const screenshotDisabled = computed((): boolean => {
    if (props.disabled) {
        return true;
    }

    return screenshotHttp.processing;
});

const readLink = async (): Promise<void> => {
    error.value = null;

    try {
        emit('read', (await linkHttp.post(source.url())) as ReadSourceResponse);
    } catch (failure) {
        if (filled(linkHttp.errors.url)) {
            return;
        }

        error.value = httpErrorMessage(
            failure,
            trans('remix.source.link_failed'),
        );
    }
};

const usePasted = (): void => {
    emit('read', {
        source: {
            network: pasted.value.network,
            url: null,
            author_name: pasted.value.author_name.trim(),
            author_handle: '',
            text: pasted.value.text.trim(),
            media_notes: '',
        },
        has_text: true,
        media: [],
        media_count: 0,
    });
};

const readScreenshot = async (event: Event): Promise<void> => {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (file === undefined) {
        return;
    }

    error.value = null;
    screenshotHttp.screenshot = file;

    try {
        emit(
            'read',
            (await screenshotHttp.post(screenshot.url())) as ReadSourceResponse,
        );
    } catch (failure) {
        if (filled(screenshotHttp.errors.screenshot)) {
            return;
        }

        error.value = httpErrorMessage(
            failure,
            trans('remix.source.screenshot_failed'),
        );
    }
};

const clearError = (): void => {
    error.value = null;
};
</script>

<template>
    <section
        class="space-y-4 rounded-lg border bg-card p-5"
        data-testid="remix-source-input"
    >
        <div>
            <h3 class="font-medium">{{ $t('remix.source.title') }}</h3>
            <p class="text-sm text-muted-foreground">
                {{ $t('remix.source.description') }}
            </p>
        </div>

        <Tabs default-value="link" @update:model-value="clearError">
            <TabsList>
                <TabsTrigger value="link" data-testid="remix-tab-link">
                    <IconLink class="size-4" />
                    {{ $t('remix.source.tabs.link') }}
                </TabsTrigger>
                <TabsTrigger value="paste" data-testid="remix-tab-paste">
                    <IconClipboardText class="size-4" />
                    {{ $t('remix.source.tabs.paste') }}
                </TabsTrigger>
                <TabsTrigger
                    value="screenshot"
                    data-testid="remix-tab-screenshot"
                >
                    <IconPhoto class="size-4" />
                    {{ $t('remix.source.tabs.screenshot') }}
                </TabsTrigger>
            </TabsList>

            <TabsContent value="link" class="mt-4">
                <form class="flex gap-2" @submit.prevent="readLink">
                    <Input
                        v-model="linkHttp.url"
                        type="url"
                        placeholder="https://x.com/someone/status/…"
                        :aria-label="$t('remix.source.link_label')"
                        data-testid="remix-url"
                    />
                    <Button
                        type="submit"
                        :loading="linkHttp.processing"
                        :disabled="readDisabled"
                        data-testid="remix-read"
                    >
                        {{ $t('remix.source.read') }}
                    </Button>
                </form>
                <p class="mt-2 text-xs text-muted-foreground">
                    {{ $t('remix.source.supported') }}
                </p>
                <p
                    v-if="linkError"
                    class="mt-2 flex items-start gap-2 text-sm text-destructive-text"
                    data-testid="remix-url-error"
                >
                    <IconAlertTriangle class="mt-0.5 size-4 shrink-0" />
                    {{ linkError }}
                </p>
            </TabsContent>

            <TabsContent value="paste" class="mt-4 space-y-3">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="remix-paste-network">{{
                            $t('remix.source.from')
                        }}</Label>
                        <NativeSelect
                            id="remix-paste-network"
                            v-model="pasted.network"
                            class="w-full"
                            data-testid="remix-paste-network"
                        >
                            <NativeSelectOption
                                v-for="network in pastedNetworks"
                                :key="network.value"
                                :value="network.value"
                            >
                                {{ network.label }}
                            </NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="space-y-2">
                        <Label for="remix-paste-author">{{
                            $t('remix.source.author')
                        }}</Label>
                        <Input
                            id="remix-paste-author"
                            v-model="pasted.author_name"
                            data-testid="remix-paste-author"
                        />
                    </div>
                </div>
                <Textarea
                    v-model="pasted.text"
                    rows="6"
                    :placeholder="$t('remix.source.text_placeholder')"
                    :aria-label="$t('remix.source.text_label')"
                    data-testid="remix-paste-text"
                />
                <Button
                    :disabled="pasteDisabled"
                    data-testid="remix-paste-use"
                    @click="usePasted"
                >
                    {{ $t('remix.source.use_text') }}
                </Button>
            </TabsContent>

            <TabsContent value="screenshot" class="mt-4 space-y-2">
                <Label for="remix-screenshot">
                    {{ $t('remix.source.screenshot_label') }}
                </Label>
                <Input
                    id="remix-screenshot"
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    :disabled="screenshotDisabled"
                    data-testid="remix-screenshot"
                    @change="readScreenshot"
                />
                <p
                    v-if="screenshotHttp.processing"
                    class="text-sm text-muted-foreground"
                    data-testid="remix-screenshot-reading"
                >
                    {{ $t('remix.source.screenshot_reading') }}
                </p>
                <p
                    v-if="screenshotError"
                    class="flex items-start gap-2 text-sm text-destructive-text"
                    data-testid="remix-screenshot-error"
                >
                    <IconAlertTriangle class="mt-0.5 size-4 shrink-0" />
                    {{ screenshotError }}
                </p>
            </TabsContent>
        </Tabs>
    </section>
</template>
