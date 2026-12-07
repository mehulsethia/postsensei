<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { IconBrain, IconPlugConnectedX, IconPlus } from '@tabler/icons-vue';
import { computed, ref } from 'vue';

import BrandChangesPanel from '@/components/create/brand/BrandChangesPanel.vue';
import BrandEntryCard from '@/components/create/brand/BrandEntryCard.vue';
import BrandEntryDialog from '@/components/create/brand/BrandEntryDialog.vue';
import BrandEntryHistoryDialog from '@/components/create/brand/BrandEntryHistoryDialog.vue';
import BrandGeneratePanel from '@/components/create/brand/BrandGeneratePanel.vue';
import BrandUsagePanel from '@/components/create/brand/BrandUsagePanel.vue';
import CreateHeader from '@/components/create/CreateHeader.vue';
import CreateTabs from '@/components/create/CreateTabs.vue';
import EmptyState from '@/components/EmptyState.vue';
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
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { entriesOfGroup, KIND_GROUPS } from '@/lib/brandBrain';
import { filled } from '@/lib/helpers';
import { index, store, update } from '@/routes/app/create/brand';
import { status } from '@/routes/app/create/brand/entries';
import type {
    BrandBrainPageProps,
    BrandEntry,
    EntryKind,
    KindGroup,
} from '@/types/brand-brain';

/**
 * Create > Brand Brain (PostSensei Phase 2). Every read and write goes
 * through Laravel to the Intelligence service for the current workspace. Copy
 * lives in `lang/<locale>/brand_brain.php`.
 */
const props = defineProps<BrandBrainPageProps>();

const section = ref('brain');
const showArchived = ref(false);
const entryDialogOpen = ref(false);
const historyDialogOpen = ref(false);
const createBrandOpen = ref(false);
const editingEntry = ref<BrandEntry | null>(null);
const historyEntry = ref<BrandEntry | null>(null);
const addKinds = ref<EntryKind[]>([]);

const brandForm = useForm({ name: '', description: '' });

const hasBrands = computed((): boolean => filled(props.brands));
const hasSeveralBrands = computed((): boolean => props.brands.length > 1);
const brandArchived = computed((): boolean => {
    if (props.brand === null) {
        return false;
    }

    return props.brand.status === 'archived';
});

const brandStatusLabel = computed((): string => {
    if (brandArchived.value) {
        return 'brand_brain.page.restore_brand';
    }

    return 'brand_brain.page.archive_brand';
});

const emptyDescription = computed((): string => {
    if (props.can.manage) {
        return 'brand_brain.page.empty.description';
    }

    return 'brand_brain.page.empty.member_description';
});

const groupEntries = (group: KindGroup): BrandEntry[] => {
    if (props.brand === null) {
        return [];
    }

    return entriesOfGroup(props.brand.entries, group, showArchived.value);
};

const hasGroupEntries = (group: KindGroup): boolean =>
    filled(groupEntries(group));

const selectBrand = (event: Event): void => {
    const { value } = event.target as HTMLSelectElement;

    router.get(index.url({ query: { brand: value } }));
};

const openCreateBrand = (): void => {
    brandForm.reset();
    brandForm.clearErrors();
    createBrandOpen.value = true;
};

const closeCreateBrand = (): void => {
    createBrandOpen.value = false;
};

const createBrand = (): void => {
    brandForm.post(store.url(), { onSuccess: closeCreateBrand });
};

const toggleBrandStatus = (): void => {
    if (props.brand === null) {
        return;
    }

    const next = brandArchived.value ? 'active' : 'archived';

    router.patch(
        update.url(props.brand.id),
        { status: next },
        { preserveScroll: true },
    );
};

const openAdd = (group: KindGroup): void => {
    editingEntry.value = null;
    addKinds.value = group.kinds;
    entryDialogOpen.value = true;
};

const openEdit = (entry: BrandEntry): void => {
    editingEntry.value = entry;
    addKinds.value = [entry.kind];
    entryDialogOpen.value = true;
};

const openHistory = (entry: BrandEntry): void => {
    historyEntry.value = entry;
    historyDialogOpen.value = true;
};

const toggleArchive = (entry: BrandEntry): void => {
    if (props.brand === null) {
        return;
    }

    const next = entry.status === 'archived' ? 'active' : 'archived';

    router.post(
        status.url([props.brand.id, entry.entry_id]),
        { status: next, expected_version: entry.version },
        { preserveScroll: true },
    );
};
</script>

<template>
    <Head :title="$t('brand_brain.page.title')" />

    <AppLayout full-width>
        <template #header>
            <CreateHeader />
        </template>

        <template v-if="can.manage && hasBrands" #header-actions>
            <Button
                variant="outline"
                data-testid="brand-new"
                @click="openCreateBrand"
            >
                <IconPlus class="size-4" />
                {{ $t('brand_brain.page.new_brand') }}
            </Button>
        </template>

        <div
            class="flex min-h-0 flex-1 flex-col overflow-hidden"
            data-testid="brand-brain-page"
        >
            <CreateTabs active="brand" />

            <div class="min-h-0 flex-1 overflow-auto px-4 pt-6 pb-12 md:px-8">
                <EmptyState
                    v-if="unavailable"
                    :icon="IconPlugConnectedX"
                    :title="$t('brand_brain.page.unavailable.title')"
                    :description="
                        $t('brand_brain.page.unavailable.description')
                    "
                    data-testid="brand-unavailable"
                />

                <EmptyState
                    v-else-if="!hasBrands"
                    :icon="IconBrain"
                    :title="$t('brand_brain.page.empty.title')"
                    :description="$t(emptyDescription)"
                    data-testid="brand-empty"
                >
                    <template v-if="can.manage" #action>
                        <Button
                            data-testid="brand-create-first"
                            @click="openCreateBrand"
                        >
                            <IconPlus class="size-4" />
                            {{ $t('brand_brain.page.create_brand_first') }}
                        </Button>
                    </template>
                </EmptyState>

                <div v-else-if="brand" class="space-y-6">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3">
                            <NativeSelect
                                v-if="hasSeveralBrands"
                                :model-value="brand.id"
                                data-testid="brand-select"
                                @change="selectBrand"
                            >
                                <NativeSelectOption
                                    v-for="option in brands"
                                    :key="option.id"
                                    :value="option.id"
                                >
                                    {{ option.name }}
                                </NativeSelectOption>
                            </NativeSelect>
                            <h2
                                v-else
                                class="font-heading text-lg font-medium"
                                data-testid="brand-name"
                            >
                                {{ brand.name }}
                            </h2>
                            <span
                                v-if="brandArchived"
                                class="text-sm text-muted-foreground"
                                >{{ $t('brand_brain.page.archived') }}</span
                            >
                        </div>
                        <Button
                            v-if="can.manage"
                            variant="ghost"
                            size="sm"
                            data-testid="brand-toggle-status"
                            @click="toggleBrandStatus"
                        >
                            {{ $t(brandStatusLabel) }}
                        </Button>
                    </div>

                    <Tabs v-model="section">
                        <TabsList>
                            <TabsTrigger
                                value="brain"
                                data-testid="brand-section-brain"
                                >{{
                                    $t('brand_brain.page.tabs.brain')
                                }}</TabsTrigger
                            >
                            <TabsTrigger
                                value="generate"
                                data-testid="brand-section-generate"
                                >{{
                                    $t('brand_brain.page.tabs.generate')
                                }}</TabsTrigger
                            >
                            <TabsTrigger
                                value="history"
                                data-testid="brand-section-history"
                                >{{
                                    $t('brand_brain.page.tabs.history')
                                }}</TabsTrigger
                            >
                            <TabsTrigger
                                value="usage"
                                data-testid="brand-section-usage"
                                >{{
                                    $t('brand_brain.page.tabs.usage')
                                }}</TabsTrigger
                            >
                        </TabsList>

                        <TabsContent value="brain" class="space-y-8 pt-4">
                            <div class="flex items-center gap-2">
                                <Switch
                                    id="brand-show-archived"
                                    v-model="showArchived"
                                    data-testid="brand-show-archived"
                                />
                                <Label for="brand-show-archived">{{
                                    $t('brand_brain.page.show_archived')
                                }}</Label>
                            </div>

                            <section
                                v-for="group in KIND_GROUPS"
                                :key="group.key"
                                class="space-y-3"
                                :data-testid="`brand-group-${group.key}`"
                            >
                                <div
                                    class="flex items-start justify-between gap-4"
                                >
                                    <div>
                                        <h3 class="font-medium">
                                            {{ $t(group.title) }}
                                        </h3>
                                        <p
                                            class="text-sm text-muted-foreground"
                                        >
                                            {{ $t(group.description) }}
                                        </p>
                                    </div>
                                    <Button
                                        v-if="can.manage"
                                        variant="outline"
                                        size="sm"
                                        :disabled="brandArchived"
                                        :data-testid="`brand-add-${group.key}`"
                                        @click="openAdd(group)"
                                    >
                                        <IconPlus class="size-4" />
                                        {{ $t('brand_brain.page.add') }}
                                    </Button>
                                </div>
                                <div
                                    v-if="hasGroupEntries(group)"
                                    class="grid gap-3 md:grid-cols-2 xl:grid-cols-3"
                                >
                                    <BrandEntryCard
                                        v-for="entry in groupEntries(group)"
                                        :key="entry.entry_id"
                                        :entry="entry"
                                        :kinds="options.kinds"
                                        :people="people"
                                        :can-manage="can.manage"
                                        @edit="openEdit"
                                        @history="openHistory"
                                        @toggle-archive="toggleArchive"
                                    />
                                </div>
                                <p v-else class="text-sm text-muted-foreground">
                                    {{ $t('brand_brain.page.nothing_yet') }}
                                </p>
                            </section>
                        </TabsContent>

                        <TabsContent value="generate" class="pt-4">
                            <BrandGeneratePanel
                                :brand="brand"
                                :options="options"
                                :can-generate="can.generate"
                            />
                        </TabsContent>

                        <TabsContent value="history" class="pt-4">
                            <BrandChangesPanel
                                :changes="changes"
                                :generations="generations"
                                :kinds="options.kinds"
                                :people="people"
                            />
                        </TabsContent>

                        <TabsContent value="usage" class="pt-4">
                            <BrandUsagePanel
                                v-if="usage"
                                :usage="usage"
                                :can-manage="can.manage"
                            />
                        </TabsContent>
                    </Tabs>

                    <BrandEntryDialog
                        v-model:open="entryDialogOpen"
                        :brand-id="brand.id"
                        :kinds="options.kinds"
                        :platforms="options.platforms"
                        :allowed-kinds="addKinds"
                        :entry="editingEntry"
                    />
                    <BrandEntryHistoryDialog
                        v-model:open="historyDialogOpen"
                        :brand-id="brand.id"
                        :entry="historyEntry"
                        :people="people"
                    />
                </div>
            </div>
        </div>

        <Dialog v-model:open="createBrandOpen">
            <DialogContent
                class="sm:max-w-lg"
                data-testid="brand-create-dialog"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        $t('brand_brain.create_dialog.title')
                    }}</DialogTitle>
                    <DialogDescription>
                        {{ $t('brand_brain.create_dialog.description') }}
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="createBrand">
                    <div class="space-y-2">
                        <Label for="brand-create-name">{{
                            $t('brand_brain.create_dialog.name')
                        }}</Label>
                        <Input
                            id="brand-create-name"
                            v-model="brandForm.name"
                            data-testid="brand-create-name"
                        />
                        <p
                            v-if="brandForm.errors.name"
                            class="text-sm text-destructive-text"
                        >
                            {{ brandForm.errors.name }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <Label for="brand-create-description">{{
                            $t('brand_brain.create_dialog.description_label')
                        }}</Label>
                        <Textarea
                            id="brand-create-description"
                            v-model="brandForm.description"
                            rows="3"
                        />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="closeCreateBrand"
                            >{{ $t('common.cancel') }}</Button
                        >
                        <Button
                            type="submit"
                            :loading="brandForm.processing"
                            data-testid="brand-create-submit"
                        >
                            {{ $t('brand_brain.create_dialog.submit') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
