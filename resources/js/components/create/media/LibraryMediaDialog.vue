<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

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
import { Textarea } from '@/components/ui/textarea';
import { update } from '@/routes/app/create/media';
import type { LibraryFolder, LibraryMedia } from '@/types/media-library';

/** Renames a library file, sets its alt text and moves it to a folder. */
const props = defineProps<{
    item: LibraryMedia | null;
    folders: LibraryFolder[];
}>();

const open = defineModel<boolean>('open', { required: true });

const NO_FOLDER = '';

const form = useForm({ name: '', alt_text: '', folder_id: NO_FOLDER });

watch(open, (isOpen) => {
    if (!isOpen || props.item === null) {
        return;
    }

    form.clearErrors();
    form.name = props.item.name;
    form.alt_text = props.item.alt_text ?? '';
    form.folder_id = props.item.folder_id ?? NO_FOLDER;
});

const close = (): void => {
    open.value = false;
};

const save = (): void => {
    if (props.item === null) {
        return;
    }

    form.patch(update.url(props.item.id), {
        preserveScroll: true,
        onSuccess: close,
    });
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent data-testid="library-media-dialog">
            <DialogHeader>
                <DialogTitle>Edit details</DialogTitle>
                <DialogDescription>
                    Alt text describes the image for people using screen
                    readers. It goes with the file into every post.
                </DialogDescription>
            </DialogHeader>
            <div class="space-y-4">
                <div class="space-y-2">
                    <Label for="library-media-name">Name</Label>
                    <Input
                        id="library-media-name"
                        v-model="form.name"
                        data-testid="library-media-name"
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">
                        {{ form.errors.name }}
                    </p>
                </div>
                <div class="space-y-2">
                    <Label for="library-media-alt">Alt text</Label>
                    <Textarea
                        id="library-media-alt"
                        v-model="form.alt_text"
                        rows="3"
                        data-testid="library-media-alt"
                    />
                </div>
                <div class="space-y-2">
                    <Label for="library-media-folder">Folder</Label>
                    <NativeSelect
                        id="library-media-folder"
                        v-model="form.folder_id"
                        data-testid="library-media-folder"
                    >
                        <NativeSelectOption :value="NO_FOLDER"
                            >No folder</NativeSelectOption
                        >
                        <NativeSelectOption
                            v-for="folder in folders"
                            :key="folder.id"
                            :value="folder.id"
                        >
                            {{ folder.name }}
                        </NativeSelectOption>
                    </NativeSelect>
                </div>
            </div>
            <DialogFooter class="gap-2">
                <Button variant="outline" @click="close">Cancel</Button>
                <Button
                    :loading="form.processing"
                    data-testid="library-media-save"
                    @click="save"
                    >Save</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
