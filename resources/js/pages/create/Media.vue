<script setup lang="ts">
import {
    Head,
    InfiniteScroll,
    router,
    useForm,
    useHttp,
} from '@inertiajs/vue3';
import {
    IconFolder,
    IconFolderPlus,
    IconPhoto,
    IconStar,
    IconUpload,
} from '@tabler/icons-vue';
import { useDebounceFn } from '@vueuse/core';
import { computed, ref, useTemplateRef } from 'vue';

import CreateHeader from '@/components/create/CreateHeader.vue';
import CreateTabs from '@/components/create/CreateTabs.vue';
import LibraryMediaCard from '@/components/create/media/LibraryMediaCard.vue';
import LibraryMediaDialog from '@/components/create/media/LibraryMediaDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { openPostComposer } from '@/composables/useGlobalPostComposer';
import AppLayout from '@/layouts/AppLayout.vue';
import { httpErrorMessage } from '@/lib/brandBrain';
import { blank } from '@/lib/helpers';
import { acceptAttribute } from '@/lib/mediaType';
import {
    destroy,
    index,
    store,
    update,
    use as useMedia,
} from '@/routes/app/create/media';
import { store as storeFolder } from '@/routes/app/create/media-folders';
import type { MediaItem } from '@/types/media';
import type {
    LibraryMedia,
    MediaLibraryPageProps,
} from '@/types/media-library';

/**
 * Create > Media (PostSensei milestone 8): the workspace's media
 * library. A file used in a post goes in as the post's own copy, so editing
 * or deleting it here never changes a post. English only (DECISIONS.md 017).
 */
const props = defineProps<MediaLibraryPageProps>();

const FAVORITES = 'favorites';
const ALL = '';

/** A filter value as the inputs hold it: missing reads as empty. */
const textOrEmpty = (value: string | null): string => {
    if (value === null) {
        return '';
    }

    return value;
};

/** An empty filter is left out of the URL. */
const nullIfBlank = (value: string): string | null => {
    if (blank(value)) {
        return null;
    }

    return value;
};

const fileInput = useTemplateRef<HTMLInputElement>('fileInput');
const search = ref(textOrEmpty(props.filters.q));
const editOpen = ref(false);
const editing = ref<LibraryMedia | null>(null);
const deleting = ref<LibraryMedia | null>(null);
const newFolderName = ref('');
const addingFolder = ref(false);
const error = ref<string | null>(null);

const upload = useForm<{ files: File[]; folder_id: string | null }>({
    files: [],
    folder_id: null,
});
const folderForm = useForm({ name: '' });
const http = useHttp({});

const currentFolder = computed((): string => textOrEmpty(props.filters.folder));
const isEmpty = computed((): boolean => blank(props.media.data));
const accept = acceptAttribute();
const deleteOpen = computed({
    get: (): boolean => deleting.value !== null,
    set: (value: boolean): void => {
        if (!value) {
            deleting.value = null;
        }
    },
});

const deleteDescription = computed((): string => {
    if (deleting.value === null) {
        return '';
    }

    return `"${deleting.value.name}" will be removed from your library. Posts that use it keep their own copy.`;
});

const folderLinkClass = (folder: string): string => {
    if (currentFolder.value === folder) {
        return 'bg-primary-selected font-medium text-primary-text';
    }

    return 'hover:bg-accent';
};

const visit = (query: Record<string, string | null>): void => {
    router.get(
        index.url({
            query: {
                folder: props.filters.folder,
                q: props.filters.q,
                sort: props.filters.sort,
                ...query,
            },
        }),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            reset: ['media'],
        },
    );
};

const pickFolder = (folder: string): void => {
    visit({ folder: nullIfBlank(folder) });
};

const runSearch = useDebounceFn((): void => {
    visit({ q: nullIfBlank(search.value) });
}, 300);

const setSort = (event: Event): void => {
    visit({ sort: (event.target as HTMLSelectElement).value });
};

const chooseFiles = (): void => {
    if (fileInput.value === null) {
        return;
    }

    fileInput.value.click();
};

const uploadFiles = (files: FileList | null): void => {
    if (files === null || files.length === 0) {
        return;
    }

    upload.files = Array.from(files);
    upload.folder_id = currentFolderId();
    upload.post(store.url(), {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => upload.reset(),
    });
};

const onFilesPicked = (event: Event): void => {
    uploadFiles((event.target as HTMLInputElement).files);
};

const onDrop = (event: DragEvent): void => {
    if (event.dataTransfer === null) {
        return;
    }

    uploadFiles(event.dataTransfer.files);
};

/** Files uploaded inside a folder go into it; favourites and all files have no folder. */
const currentFolderId = (): string | null => {
    if (currentFolder.value === ALL || currentFolder.value === FAVORITES) {
        return null;
    }

    return currentFolder.value;
};

const startFolder = (): void => {
    addingFolder.value = true;
};

const createFolder = (): void => {
    folderForm.name = newFolderName.value;
    folderForm.post(storeFolder.url(), {
        preserveScroll: true,
        onSuccess: () => {
            newFolderName.value = '';
            addingFolder.value = false;
        },
    });
};

const openEdit = (item: LibraryMedia): void => {
    editing.value = item;
    editOpen.value = true;
};

const toggleFavorite = (item: LibraryMedia): void => {
    router.patch(
        update.url(item.id),
        { favorite: !item.favorite },
        { preserveScroll: true, preserveState: true },
    );
};

const askDelete = (item: LibraryMedia): void => {
    deleting.value = item;
};

const confirmDelete = (): void => {
    if (deleting.value === null) {
        return;
    }

    router.delete(destroy.url(deleting.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = null;
        },
    });
};

/** Copies the file as an upload and opens a new post with it. */
const useInPost = async (item: LibraryMedia): Promise<void> => {
    error.value = null;

    try {
        const response = (await http.post(useMedia.url(item.id))) as {
            media: MediaItem;
        };

        openPostComposer({
            draft: {
                content: '',
                media: [response.media],
                scheduled_at: null,
                label_ids: [],
            },
        });
    } catch (failure) {
        error.value = httpErrorMessage(
            failure,
            "Couldn't add this file to a post. Try again.",
        );
    }
};
</script>

<template>
    <Head title="Media" />

    <AppLayout full-width>
        <template #header>
            <CreateHeader />
        </template>

        <div
            class="flex min-h-0 flex-1 flex-col overflow-hidden"
            data-testid="media-library-page"
        >
            <CreateTabs active="media" />

            <div
                class="grid min-h-0 flex-1 gap-6 overflow-auto px-4 pt-6 pb-12 md:px-8 lg:grid-cols-[220px_minmax(0,1fr)]"
            >
                <aside class="space-y-1" data-testid="media-library-folders">
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 rounded-full px-3 py-1.5 text-left text-sm"
                        :class="folderLinkClass(ALL)"
                        data-testid="media-folder-all"
                        @click="pickFolder(ALL)"
                    >
                        <IconPhoto class="size-4" />
                        All files
                    </button>
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 rounded-full px-3 py-1.5 text-left text-sm"
                        :class="folderLinkClass(FAVORITES)"
                        data-testid="media-folder-favorites"
                        @click="pickFolder(FAVORITES)"
                    >
                        <IconStar class="size-4" />
                        Favourites
                    </button>
                    <p
                        class="px-3 pt-4 pb-1 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Folders
                    </p>
                    <button
                        v-for="folder in folders"
                        :key="folder.id"
                        type="button"
                        class="flex w-full items-center gap-2 rounded-full px-3 py-1.5 text-left text-sm"
                        :class="folderLinkClass(folder.id)"
                        :data-testid="`media-folder-${folder.id}`"
                        @click="pickFolder(folder.id)"
                    >
                        <IconFolder class="size-4" />
                        <span class="min-w-0 flex-1 truncate">{{
                            folder.name
                        }}</span>
                        <span class="text-xs text-muted-foreground">{{
                            folder.count
                        }}</span>
                    </button>
                    <form
                        v-if="addingFolder"
                        class="flex gap-1 px-1 pt-1"
                        @submit.prevent="createFolder"
                    >
                        <Input
                            v-model="newFolderName"
                            placeholder="Folder name"
                            data-testid="media-folder-name"
                        />
                        <Button
                            type="submit"
                            size="sm"
                            :loading="folderForm.processing"
                            data-testid="media-folder-create"
                            >Add</Button
                        >
                    </form>
                    <Button
                        v-else
                        variant="ghost"
                        size="sm"
                        data-testid="media-folder-new"
                        @click="startFolder"
                    >
                        <IconFolderPlus class="size-4" />
                        New folder
                    </Button>
                </aside>

                <div class="min-w-0 space-y-4">
                    <div
                        class="flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground"
                        data-testid="media-library-dropzone"
                        @dragover.prevent
                        @drop.prevent="onDrop"
                    >
                        <IconUpload class="size-6" />
                        <p>
                            Drop images, videos or PDFs here, or
                            <button
                                type="button"
                                class="font-medium text-primary-text underline underline-offset-4"
                                data-testid="media-library-browse"
                                @click="chooseFiles"
                            >
                                browse</button
                            >.
                        </p>
                        <input
                            ref="fileInput"
                            type="file"
                            multiple
                            class="hidden"
                            :accept="accept"
                            data-testid="media-library-input"
                            @change="onFilesPicked"
                        />
                        <p
                            v-if="upload.processing"
                            class="text-foreground"
                            data-testid="media-library-uploading"
                        >
                            Uploading…
                        </p>
                        <p
                            v-if="upload.hasErrors"
                            class="text-destructive"
                            data-testid="media-library-upload-error"
                        >
                            Some files couldn't be uploaded. Use images, MP4 or
                            MOV videos, or PDFs.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Input
                            v-model="search"
                            class="max-w-xs"
                            placeholder="Search by name"
                            data-testid="media-library-search"
                            @update:model-value="runSearch"
                        />
                        <NativeSelect
                            :model-value="filters.sort"
                            data-testid="media-library-sort"
                            @change="setSort"
                        >
                            <NativeSelectOption value="newest"
                                >Newest first</NativeSelectOption
                            >
                            <NativeSelectOption value="oldest"
                                >Oldest first</NativeSelectOption
                            >
                            <NativeSelectOption value="name"
                                >By name</NativeSelectOption
                            >
                        </NativeSelect>
                    </div>

                    <p
                        v-if="error"
                        class="text-sm text-destructive"
                        data-testid="media-library-error"
                    >
                        {{ error }}
                    </p>

                    <EmptyState
                        v-if="!hasData"
                        :icon="IconPhoto"
                        title="Your media library is empty"
                        description="Keep your photos, videos and PDFs here, then use them in any post."
                        data-testid="media-library-empty"
                    />
                    <EmptyState
                        v-else-if="isEmpty"
                        :icon="IconPhoto"
                        title="No files here"
                        description="Try another folder or search."
                        data-testid="media-library-no-results"
                    />
                    <InfiniteScroll
                        v-else
                        data="media"
                        items-element="#media-library-grid"
                        preserve-url
                    >
                        <div
                            id="media-library-grid"
                            class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-5"
                        >
                            <LibraryMediaCard
                                v-for="item in media.data"
                                :key="item.id"
                                :item="item"
                                @use="useInPost(item)"
                                @edit="openEdit(item)"
                                @favorite="toggleFavorite(item)"
                                @remove="askDelete(item)"
                            />
                        </div>
                    </InfiniteScroll>
                </div>
            </div>
        </div>

        <LibraryMediaDialog
            v-model:open="editOpen"
            :item="editing"
            :folders="folders"
        />

        <AlertDialog v-model:open="deleteOpen">
            <AlertDialogContent data-testid="media-library-delete-dialog">
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete this file?</AlertDialogTitle>
                    <AlertDialogDescription>{{
                        deleteDescription
                    }}</AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <Button
                        variant="destructive"
                        data-testid="media-library-delete-confirm"
                        @click="confirmDelete"
                        >Delete</Button
                    >
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </AppLayout>
</template>
