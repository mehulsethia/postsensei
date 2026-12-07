<script setup lang="ts">
import { Form } from '@inertiajs/vue3';

import AiKeyController from '@/actions/App/Http/Controllers/App/AiKeyController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AiProviderOption } from '@/types/ai-key';

/**
 * Adds or replaces a workspace's key for one provider. The server checks the key with the
 * provider before saving it, so a wrong key comes back as an error on the field.
 */
const props = defineProps<{
    provider: AiProviderOption | null;
}>();

const open = defineModel<boolean>('open', { default: false });

const closeDialog = (): void => {
    open.value = false;
};

const providerLabel = (): string => {
    if (props.provider === null) {
        return '';
    }

    return props.provider.label;
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md" data-testid="add-ai-key-dialog">
            <DialogHeader>
                <DialogTitle>
                    {{
                        $t('ai_keys.add_dialog.title', {
                            provider: providerLabel(),
                        })
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        $t('ai_keys.add_dialog.description', {
                            provider: providerLabel(),
                        })
                    }}
                </DialogDescription>
            </DialogHeader>
            <Form
                v-if="provider"
                v-bind="AiKeyController.store.form()"
                class="space-y-4"
                :options="{ preserveScroll: true }"
                reset-on-success
                v-slot="{ errors, processing }"
                @success="closeDialog"
            >
                <input type="hidden" name="provider" :value="provider.value" />
                <div class="grid gap-2">
                    <Label for="ai-key-input">
                        {{ $t('ai_keys.add_dialog.label') }}
                    </Label>
                    <Input
                        id="ai-key-input"
                        name="api_key"
                        type="password"
                        autocomplete="off"
                        data-testid="ai-key-input"
                        :placeholder="
                            $t('ai_keys.add_dialog.placeholder', {
                                provider: providerLabel(),
                            })
                        "
                    />
                    <InputError :message="errors.api_key" />
                    <a
                        :href="provider.keys_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-sm text-primary-text underline-offset-4 hover:underline"
                        data-testid="ai-key-get-key"
                    >
                        {{
                            $t('ai_keys.add_dialog.get_key', {
                                provider: providerLabel(),
                            })
                        }}
                    </a>
                </div>
                <DialogFooter>
                    <Button type="button" variant="ghost" @click="closeDialog">
                        {{ $t('common.cancel') }}
                    </Button>
                    <Button
                        type="submit"
                        :loading="processing"
                        data-testid="ai-key-submit"
                    >
                        {{ $t('ai_keys.add_dialog.submit') }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
