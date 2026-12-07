<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { ref, watch } from 'vue';

import BrandEntryProvenance from '@/components/create/brand/BrandEntryProvenance.vue';
import { Badge } from '@/components/ui/badge';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { httpErrorMessage, type Translate } from '@/lib/brandBrain';
import { history } from '@/routes/app/create/brand/entries';
import type { BrandEntry } from '@/types/brand-brain';

/** Every version of one entry, newest first, with who wrote it and why. */
const props = defineProps<{
    brandId: string;
    entry: BrandEntry | null;
    people: Record<string, string>;
}>();

const open = defineModel<boolean>('open', { default: false });

const http = useHttp<Record<string, never>, { versions: BrandEntry[] }>({});
const versions = ref<BrandEntry[]>([]);
const error = ref<string | null>(null);

const load = async (entry: BrandEntry): Promise<void> => {
    versions.value = [];
    error.value = null;

    try {
        const response = await http.get(
            history.url([props.brandId, entry.entry_id]),
        );
        versions.value = response.versions;
    } catch (failure) {
        error.value = httpErrorMessage(
            failure,
            trans('brand_brain.history_dialog.load_failed'),
        );
    }
};

watch(open, (isOpen) => {
    if (isOpen && props.entry !== null) {
        void load(props.entry);
    }
});

const statusVariant = (
    version: BrandEntry,
): 'secondary' | 'success' | 'destructive-subtle' => {
    if (version.status === 'active') {
        return 'success';
    }

    if (version.status === 'archived') {
        return 'destructive-subtle';
    }

    return 'secondary';
};

const isCorrection = (version: BrandEntry): boolean => {
    return version.source_type === 'correction';
};

const versionTitle = (version: BrandEntry, $t: Translate): string => {
    return $t('brand_brain.history_dialog.version', {
        version: String(version.version),
    });
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="max-h-[85vh] overflow-y-auto sm:max-w-2xl"
            data-testid="brand-entry-history-dialog"
        >
            <DialogHeader>
                <DialogTitle>{{
                    $t('brand_brain.history_dialog.title')
                }}</DialogTitle>
                <DialogDescription>
                    {{ $t('brand_brain.history_dialog.description') }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="http.processing" class="flex justify-center py-8">
                <Spinner />
            </div>
            <p v-else-if="error" class="text-sm text-destructive-text">
                {{ error }}
            </p>

            <ol v-else class="space-y-4" data-testid="brand-entry-versions">
                <li
                    v-for="version in versions"
                    :key="version.id"
                    class="space-y-2 rounded-lg border p-4"
                    :data-testid="`brand-entry-version-${version.version}`"
                >
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-medium">{{
                            versionTitle(version, $t)
                        }}</span>
                        <Badge :variant="statusVariant(version)">{{
                            $t(`brand_brain.statuses.${version.status}`)
                        }}</Badge>
                        <Badge v-if="isCorrection(version)" variant="info">
                            {{ $t('brand_brain.history_dialog.correction') }}
                        </Badge>
                    </div>
                    <p class="text-sm font-medium">{{ version.title }}</p>
                    <p
                        class="text-sm whitespace-pre-line text-muted-foreground"
                    >
                        {{ version.body }}
                    </p>
                    <p v-if="version.change_reason" class="text-sm">
                        <span class="font-medium">{{
                            $t('brand_brain.history_dialog.why')
                        }}</span>
                        {{ version.change_reason }}
                    </p>
                    <BrandEntryProvenance :entry="version" :people="people" />
                </li>
            </ol>
        </DialogContent>
    </Dialog>
</template>
