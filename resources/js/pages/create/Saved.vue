<script setup lang="ts">
import { Head, InfiniteScroll, router } from '@inertiajs/vue3';
import { IconBookmarks } from '@tabler/icons-vue';
import { computed, ref, watch } from 'vue';

import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
import CreateHeader from '@/components/create/CreateHeader.vue';
import CreateTabs from '@/components/create/CreateTabs.vue';
import SavedAddLink from '@/components/create/saved/SavedAddLink.vue';
import SavedItemCard from '@/components/create/saved/SavedItemCard.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Input } from '@/components/ui/input';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import debounce from '@/debounce';
import AppLayout from '@/layouts/AppLayout.vue';
import { blank } from '@/lib/helpers';
import { destroy, index } from '@/routes/app/create/saved';
import type { SavedItem, SavedPageProps } from '@/types/saved';

/**
 * Create > Saved (DECISIONS.md 027): posts liked elsewhere, sent by the Chrome extension or
 * saved from a link, to remix or keep as ideas.
 */
const props = defineProps<SavedPageProps>();

const network = ref<string>(props.filters.network ?? '');
const search = ref<string>(props.filters.search ?? '');
const dismissModal = ref<InstanceType<typeof ConfirmDeleteModal> | null>(null);

const hasNoResults = computed((): boolean => blank(props.items.data));

const reload = (): void => {
    router.get(
        index.url(),
        {
            network: network.value || undefined,
            search: search.value || undefined,
        },
        { preserveState: true, preserveScroll: true, reset: ['items'] },
    );
};

const reloadForSearch = debounce(reload, 300);

watch(search, () => reloadForSearch());
watch(network, () => reload());

const confirmDismiss = (item: SavedItem): void => {
    dismissModal.value?.open({
        url: destroy.url(item.id),
        visit: { reset: ['items'] },
    });
};
</script>

<template>
    <Head title="Saved" />

    <AppLayout full-width>
        <template #header>
            <CreateHeader />
        </template>

        <div
            class="flex min-h-0 flex-1 flex-col overflow-hidden"
            data-testid="saved-page"
        >
            <CreateTabs active="saved" />

            <div class="min-h-0 flex-1 overflow-auto px-4 pt-6 pb-12 md:px-8">
                <div class="mx-auto max-w-6xl space-y-6">
                    <SavedAddLink />

                    <EmptyState
                        v-if="!hasData"
                        :icon="IconBookmarks"
                        title="Nothing saved yet"
                        description="Save posts you like with the PostSensei Chrome extension, or paste a link above. Then remix them in your voice or keep them as ideas."
                        data-testid="saved-empty"
                    />

                    <template v-else>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <Input
                                v-model="search"
                                type="search"
                                placeholder="Search saved posts"
                                aria-label="Search saved posts"
                                class="sm:max-w-xs"
                                data-testid="saved-search"
                            />
                            <NativeSelect
                                v-model="network"
                                aria-label="Network"
                                data-testid="saved-network"
                            >
                                <NativeSelectOption value=""
                                    >All networks</NativeSelectOption
                                >
                                <NativeSelectOption
                                    v-for="option in networks"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </NativeSelectOption>
                            </NativeSelect>
                        </div>

                        <EmptyState
                            v-if="hasNoResults"
                            :icon="IconBookmarks"
                            title="No saved posts match"
                            description="Try another search or network."
                            data-testid="saved-no-results"
                        />

                        <InfiniteScroll
                            v-else
                            data="items"
                            items-element="#saved-items"
                            preserve-url
                        >
                            <div
                                id="saved-items"
                                class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
                            >
                                <SavedItemCard
                                    v-for="item in items.data"
                                    :key="item.id"
                                    :item="item"
                                    :can-remix="canRemix"
                                    @dismiss="confirmDismiss"
                                />
                            </div>
                        </InfiniteScroll>
                    </template>
                </div>
            </div>
        </div>

        <ConfirmDeleteModal
            ref="dismissModal"
            title="Dismiss this saved post?"
            description="It's removed from Saved. Ideas you kept from it stay."
            action="Dismiss"
            action-test-id="saved-dismiss-confirm"
        />
    </AppLayout>
</template>
