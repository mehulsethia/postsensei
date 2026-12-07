<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import {
    kindOption,
    parseTerms,
    termsText,
    type Translate,
} from '@/lib/brandBrain';
import { store, update } from '@/routes/app/create/brand/entries';
import type {
    BrandEntry,
    EntryKind,
    KindOption,
    Option,
    TargetPlatform,
} from '@/types/brand-brain';

/**
 * Adds an entry, or saves a new version of one. Nothing is overwritten: the
 * service keeps every earlier version, and a correction says what it fixes.
 */
const props = defineProps<{
    brandId: string;
    kinds: KindOption[];
    platforms: Option<TargetPlatform>[];
    /** The kinds offered when adding; the first is preselected. */
    allowedKinds: EntryKind[];
    entry: BrandEntry | null;
}>();

const open = defineModel<boolean>('open', { default: false });

const form = useForm({
    kind: 'fact' as EntryKind,
    title: '',
    body: '',
    terms: [] as string[],
    platform: '' as TargetPlatform | '',
    source_url: '',
    verification: 'confirmed',
    sensitivity: 'normal',
    source_reference: '',
    expected_version: 0,
    change_reason: '',
    is_correction: false,
});

/** Kinds that can cite a link as their source. */
const SOURCE_LINK_KINDS: EntryKind[] = ['fact', 'achievement', 'story'];
/** Kinds written for one network. */
const PLATFORM_KINDS: EntryKind[] = ['sample'];

const termsInput = ref('');
const isEditing = computed((): boolean => props.entry !== null);
const selectedKind = computed(() => kindOption(props.kinds, form.kind));

const takesTerms = computed((): boolean => {
    if (selectedKind.value === undefined) {
        return false;
    }

    return selectedKind.value.takes_terms;
});

const showsPlatform = computed((): boolean =>
    PLATFORM_KINDS.includes(form.kind),
);
const showsSourceUrl = computed((): boolean =>
    SOURCE_LINK_KINDS.includes(form.kind),
);
const kindChoices = computed((): KindOption[] =>
    props.kinds.filter((kind) => props.allowedKinds.includes(kind.value)),
);

const confirmed = computed({
    get: (): boolean => form.verification === 'confirmed',
    set: (value: boolean): void => {
        form.verification = value ? 'confirmed' : 'unverified';
    },
});

const isPrivate = computed({
    get: (): boolean => form.sensitivity === 'private',
    set: (value: boolean): void => {
        form.sensitivity = value ? 'private' : 'normal';
    },
});

const kindDescription = computed((): string => {
    if (selectedKind.value === undefined) {
        return '';
    }

    return selectedKind.value.description;
});

const dialogTitle = ($t: Translate): string => {
    if (!isEditing.value) {
        return $t('brand_brain.entry_dialog.add_title');
    }

    if (selectedKind.value === undefined) {
        return $t('brand_brain.entry_dialog.edit_title');
    }

    return $t('brand_brain.entry_dialog.edit_kind', {
        kind: selectedKind.value.label,
    });
};

const submitLabel = computed((): string => {
    if (isEditing.value) {
        return 'brand_brain.entry_dialog.save_version';
    }

    return 'brand_brain.entry_dialog.add';
});

const fillFromEntry = (entry: BrandEntry): void => {
    form.kind = entry.kind;
    form.title = entry.title;
    form.body = entry.body;
    form.platform = entry.attributes.platform ?? '';
    form.source_url = entry.attributes.source_url ?? '';
    form.verification = entry.verification;
    form.sensitivity = entry.sensitivity;
    form.source_reference = entry.source_reference ?? '';
    form.expected_version = entry.version;
    termsInput.value = termsText(entry.attributes.terms);
};

const reset = (): void => {
    form.reset();
    form.clearErrors();
    termsInput.value = '';

    if (props.entry !== null) {
        fillFromEntry(props.entry);

        return;
    }

    form.kind = props.allowedKinds[0] ?? 'fact';
};

watch(open, (isOpen) => {
    if (isOpen) {
        reset();
    }
});

const close = (): void => {
    open.value = false;
};

const submit = (): void => {
    form.terms = parseTerms(termsInput.value);

    const options = {
        preserveScroll: true,
        onSuccess: close,
    };

    if (props.entry !== null) {
        form.post(update.url([props.brandId, props.entry.entry_id]), options);

        return;
    }

    form.post(store.url(props.brandId), options);
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="max-h-[90vh] overflow-y-auto sm:max-w-xl"
            data-testid="brand-entry-dialog"
        >
            <DialogHeader>
                <DialogTitle>{{ dialogTitle($t) }}</DialogTitle>
                <DialogDescription>
                    {{ kindDescription }}
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-5" @submit.prevent="submit">
                <p
                    v-if="form.errors.expected_version"
                    class="rounded-md bg-destructive/10 p-3 text-sm text-destructive-text"
                    data-testid="brand-entry-conflict"
                >
                    {{ form.errors.expected_version }}
                </p>

                <div v-if="!isEditing" class="space-y-2">
                    <Label for="brand-entry-kind">{{
                        $t('brand_brain.entry_dialog.type')
                    }}</Label>
                    <NativeSelect
                        id="brand-entry-kind"
                        v-model="form.kind"
                        class="w-full"
                        data-testid="brand-entry-kind"
                    >
                        <NativeSelectOption
                            v-for="kind in kindChoices"
                            :key="kind.value"
                            :value="kind.value"
                        >
                            {{ kind.label }}
                        </NativeSelectOption>
                    </NativeSelect>
                </div>

                <div class="space-y-2">
                    <Label for="brand-entry-title">{{
                        $t('brand_brain.entry_dialog.title')
                    }}</Label>
                    <Input
                        id="brand-entry-title"
                        v-model="form.title"
                        data-testid="brand-entry-title"
                    />
                    <p
                        v-if="form.errors.title"
                        class="text-sm text-destructive-text"
                    >
                        {{ form.errors.title }}
                    </p>
                </div>

                <div class="space-y-2">
                    <Label for="brand-entry-body">{{
                        $t('brand_brain.entry_dialog.details')
                    }}</Label>
                    <Textarea
                        id="brand-entry-body"
                        v-model="form.body"
                        rows="5"
                        data-testid="brand-entry-body"
                    />
                    <p
                        v-if="form.errors.body"
                        class="text-sm text-destructive-text"
                    >
                        {{ form.errors.body }}
                    </p>
                </div>

                <div v-if="takesTerms" class="space-y-2">
                    <Label for="brand-entry-terms">{{
                        $t('brand_brain.entry_dialog.terms')
                    }}</Label>
                    <Input
                        id="brand-entry-terms"
                        v-model="termsInput"
                        :placeholder="
                            $t('brand_brain.entry_dialog.terms_placeholder')
                        "
                        data-testid="brand-entry-terms"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ $t('brand_brain.entry_dialog.terms_help') }}
                    </p>
                    <p
                        v-if="form.errors.terms"
                        class="text-sm text-destructive-text"
                    >
                        {{ form.errors.terms }}
                    </p>
                </div>

                <div v-if="showsPlatform" class="space-y-2">
                    <Label for="brand-entry-platform">{{
                        $t('brand_brain.entry_dialog.written_for')
                    }}</Label>
                    <NativeSelect
                        id="brand-entry-platform"
                        v-model="form.platform"
                        class="w-full"
                    >
                        <NativeSelectOption value="">{{
                            $t('brand_brain.entry_dialog.any_network')
                        }}</NativeSelectOption>
                        <NativeSelectOption
                            v-for="platform in platforms"
                            :key="platform.value"
                            :value="platform.value"
                        >
                            {{ platform.label }}
                        </NativeSelectOption>
                    </NativeSelect>
                </div>

                <div v-if="showsSourceUrl" class="space-y-2">
                    <Label for="brand-entry-source-url">{{
                        $t('brand_brain.entry_dialog.source_link')
                    }}</Label>
                    <Input
                        id="brand-entry-source-url"
                        v-model="form.source_url"
                        placeholder="https://"
                        data-testid="brand-entry-source-url"
                    />
                    <p
                        v-if="form.errors.source_url"
                        class="text-sm text-destructive-text"
                    >
                        {{ form.errors.source_url }}
                    </p>
                </div>

                <div class="space-y-2">
                    <Label for="brand-entry-source-reference">{{
                        $t('brand_brain.entry_dialog.source_reference')
                    }}</Label>
                    <Input
                        id="brand-entry-source-reference"
                        v-model="form.source_reference"
                        :placeholder="
                            $t(
                                'brand_brain.entry_dialog.source_reference_placeholder',
                            )
                        "
                    />
                </div>

                <div class="space-y-3 rounded-lg border p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <Label for="brand-entry-confirmed">{{
                                $t('brand_brain.entry_dialog.confirmed')
                            }}</Label>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    $t(
                                        'brand_brain.entry_dialog.confirmed_help',
                                    )
                                }}
                            </p>
                        </div>
                        <Switch
                            id="brand-entry-confirmed"
                            v-model="confirmed"
                            data-testid="brand-entry-confirmed"
                        />
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <Label for="brand-entry-private">{{
                                $t('brand_brain.entry.private')
                            }}</Label>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    $t('brand_brain.entry_dialog.private_help')
                                }}
                            </p>
                        </div>
                        <Switch
                            id="brand-entry-private"
                            v-model="isPrivate"
                            data-testid="brand-entry-private"
                        />
                    </div>
                </div>

                <template v-if="isEditing">
                    <div class="flex items-center gap-2">
                        <Checkbox
                            id="brand-entry-correction"
                            v-model="form.is_correction"
                            data-testid="brand-entry-correction"
                        />
                        <Label for="brand-entry-correction">
                            {{ $t('brand_brain.entry_dialog.is_correction') }}
                        </Label>
                    </div>
                    <div class="space-y-2">
                        <Label for="brand-entry-reason">{{
                            $t('brand_brain.entry_dialog.change_reason')
                        }}</Label>
                        <Input
                            id="brand-entry-reason"
                            v-model="form.change_reason"
                            data-testid="brand-entry-reason"
                        />
                        <p
                            v-if="form.errors.change_reason"
                            class="text-sm text-destructive-text"
                        >
                            {{ form.errors.change_reason }}
                        </p>
                    </div>
                </template>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        data-testid="brand-entry-cancel"
                        @click="close"
                    >
                        {{ $t('common.cancel') }}
                    </Button>
                    <Button
                        type="submit"
                        :loading="form.processing"
                        data-testid="brand-entry-submit"
                    >
                        {{ $t(submitLabel) }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
