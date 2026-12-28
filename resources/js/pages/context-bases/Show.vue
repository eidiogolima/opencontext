<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronRight,
    Download,
    File as FileIcon,
    FilePlus,
    FileText,
    Folder,
    FolderPlus,
    Library,
    MoreHorizontal,
    Pencil,
    Trash2,
    Upload,
} from '@lucide/vue';
import { ref } from 'vue';
import ContextBaseController from '@/actions/App/Http/Controllers/ContextBases/ContextBaseController';
import ContextNodeController from '@/actions/App/Http/Controllers/ContextNodes/ContextNodeController';
import ContextBaseFields from '@/components/context-bases/ContextBaseFields.vue';
import NameDialog from '@/components/context-bases/NameDialog.vue';
import Heading from '@/components/Heading.vue';
import PageContainer from '@/components/PageContainer.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Spinner } from '@/components/ui/spinner';
import { contextBaseColorHex } from '@/lib/contextBaseColors';
import { trans } from '@/lib/translation';
import { index } from '@/routes/context-bases';
import type {
    ContextBase,
    ContextBaseColor,
    ContextNode,
} from '@/types/context-base';

const props = defineProps<{
    contextBase: ContextBase;
    colors: ContextBaseColor[];
    nodes: ContextNode[];
    folderId: number | null;
    breadcrumbs: { id: number; name: string }[];
}>();

const ACCEPT =
    '.pdf,.txt,.md,.csv,.json,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.webp,.gif';

const baseId = props.contextBase.id;
const fileInput = ref<HTMLInputElement | null>(null);
const createType = ref<'folder' | 'page' | null>(null);
const createOpen = ref(false);
const renaming = ref<ContextNode | null>(null);
const renameOpen = ref(false);
const deleting = ref<ContextNode | null>(null);
const deleteOpen = ref(false);

function folderUrl(folder: number | null): string {
    return ContextBaseController.show.url(
        { context_base: baseId },
        folder === null ? undefined : { query: { folder } },
    );
}

function nodeUrl(node: ContextNode): string {
    if (node.type === 'folder') {
        return folderUrl(node.id);
    }

    if (node.type === 'page') {
        return ContextNodeController.show.url({
            context_base: baseId,
            context_node: node.id,
        });
    }

    return fileUrl(node);
}

function fileUrl(node: ContextNode, download = false): string {
    return ContextNodeController.file.url(
        { context_base: baseId, context_node: node.id },
        download ? { query: { download: 1 } } : undefined,
    );
}

function startCreate(type: 'folder' | 'page') {
    createType.value = type;
    createOpen.value = true;
}

function create(name: string) {
    router.post(
        ContextNodeController.store.url({ context_base: baseId }),
        { type: createType.value, name, parent_id: props.folderId },
        { preserveScroll: true },
    );
}

function startRename(node: ContextNode) {
    renaming.value = node;
    renameOpen.value = true;
}

function rename(name: string) {
    if (!renaming.value) {
        return;
    }

    router.put(
        ContextNodeController.update.url({
            context_base: baseId,
            context_node: renaming.value.id,
        }),
        { name },
        { preserveScroll: true },
    );
}

function startDelete(node: ContextNode) {
    deleting.value = node;
    deleteOpen.value = true;
}

function confirmDelete() {
    if (!deleting.value) {
        return;
    }

    router.delete(
        ContextNodeController.destroy.url({
            context_base: baseId,
            context_node: deleting.value.id,
        }),
        { preserveScroll: true, onFinish: () => (deleteOpen.value = false) },
    );
}

function upload(event: Event) {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);

    if (files.length === 0) {
        return;
    }

    router.post(
        ContextNodeController.upload.url({ context_base: baseId }),
        { files, parent_id: props.folderId },
        {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                input.value = '';
            },
        },
    );
}

function formatSize(size: number | null): string {
    if (size === null) {
        return '';
    }

    if (size < 1024) {
        return `${size} B`;
    }

    if (size < 1024 * 1024) {
        return `${Math.round(size / 1024)} KB`;
    }

    return `${(size / 1024 / 1024).toFixed(1)} MB`;
}

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Context bases', href: index() }],
    },
});
</script>

<template>
    <Head :title="props.contextBase.name" />

    <PageContainer>
        <div class="flex items-center gap-4">
            <span
                class="flex size-14 shrink-0 items-center justify-center rounded-full text-[#1a1a1a]"
                :style="{
                    backgroundColor: contextBaseColorHex[props.contextBase.color],
                }"
            >
                <Library class="size-6" />
            </span>
            <Heading
                :title="props.contextBase.name"
                :description="
                    props.contextBase.description || trans('No description')
                "
            />
        </div>

        <section class="flex flex-col gap-4" data-test="context-explorer">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav
                    class="flex flex-wrap items-center gap-1 text-sm text-muted-foreground"
                >
                    <Link
                        :href="folderUrl(null)"
                        class="rounded-full px-2 py-1 hover:bg-muted hover:text-foreground"
                        :class="{ 'font-medium text-foreground': folderId === null }"
                    >
                        {{ trans('All files') }}
                    </Link>
                    <template v-for="crumb in breadcrumbs" :key="crumb.id">
                        <ChevronRight class="size-3.5" />
                        <Link
                            :href="folderUrl(crumb.id)"
                            class="rounded-full px-2 py-1 hover:bg-muted hover:text-foreground"
                            :class="{
                                'font-medium text-foreground':
                                    crumb.id === folderId,
                            }"
                        >
                            {{ crumb.name }}
                        </Link>
                    </template>
                </nav>

                <div v-if="props.contextBase.can_update" class="flex flex-wrap gap-2">
                    <Button
                        variant="secondary"
                        class="rounded-full"
                        data-test="new-folder-button"
                        @click="startCreate('folder')"
                    >
                        <FolderPlus />
                        {{ trans('New folder') }}
                    </Button>
                    <Button
                        variant="secondary"
                        class="rounded-full"
                        data-test="new-page-button"
                        @click="startCreate('page')"
                    >
                        <FilePlus />
                        {{ trans('New page') }}
                    </Button>
                    <Button
                        class="rounded-full"
                        data-test="upload-files-button"
                        @click="fileInput?.click()"
                    >
                        <Upload />
                        {{ trans('Upload files') }}
                    </Button>
                    <input
                        ref="fileInput"
                        type="file"
                        multiple
                        class="hidden"
                        :accept="ACCEPT"
                        data-test="upload-files-input"
                        @change="upload"
                    />
                </div>
            </div>

            <div
                v-if="nodes.length === 0"
                class="rounded-[2rem] border border-dashed px-6 py-10 text-center text-sm text-muted-foreground"
            >
                {{
                    trans(
                        'This place is empty. Upload PDFs and documents, create folders or write a page.',
                    )
                }}
            </div>

            <ul v-else class="flex flex-col gap-2">
                <li
                    v-for="node in nodes"
                    :key="node.id"
                    class="flex items-center gap-3 rounded-2xl border bg-card px-4 py-3"
                    data-test="context-node"
                >
                    <component
                        :is="
                            node.type === 'folder'
                                ? Folder
                                : node.type === 'page'
                                  ? FileText
                                  : FileIcon
                        "
                        class="size-5 shrink-0"
                        :style="{
                            color: contextBaseColorHex[props.contextBase.color],
                        }"
                    />
                    <component
                        :is="node.type === 'file' ? 'a' : Link"
                        :href="nodeUrl(node)"
                        :target="node.type === 'file' ? '_blank' : undefined"
                        class="min-w-0 flex-1 truncate text-sm font-medium hover:underline"
                    >
                        {{ node.name }}
                    </component>
                    <span
                        v-if="node.type === 'file'"
                        class="hidden shrink-0 text-xs text-muted-foreground sm:inline"
                    >
                        {{ formatSize(node.size) }}
                    </span>
                    <DropdownMenu v-if="props.contextBase.can_update">
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-8 rounded-full"
                                :aria-label="trans('Actions')"
                            >
                                <MoreHorizontal />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem
                                v-if="node.type === 'file'"
                                as-child
                            >
                                <a :href="fileUrl(node, true)">
                                    <Download />
                                    {{ trans('Download') }}
                                </a>
                            </DropdownMenuItem>
                            <DropdownMenuItem @select="startRename(node)">
                                <Pencil />
                                {{ trans('Rename') }}
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                variant="destructive"
                                @select="startDelete(node)"
                            >
                                <Trash2 />
                                {{ trans('Delete') }}
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </li>
            </ul>
        </section>

        <NameDialog
            v-model:open="createOpen"
            :title="
                createType === 'folder' ? trans('New folder') : trans('New page')
            "
            :submit-label="trans('Create')"
            :placeholder="trans('Name')"
            @submit="create"
        />
        <NameDialog
            v-model:open="renameOpen"
            :title="trans('Rename')"
            :initial="renaming?.name"
            :submit-label="trans('Save changes')"
            @submit="rename"
        />
        <Dialog v-model:open="deleteOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ trans('Delete') }}</DialogTitle>
                    <DialogDescription>
                        {{
                            trans(
                                'Are you sure you want to delete :name? This action cannot be undone.',
                                { name: deleting?.name ?? '' },
                            )
                        }}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">{{
                            trans('Cancel')
                        }}</Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        data-test="confirm-delete-node-button"
                        @click="confirmDelete"
                    >
                        {{ trans('Delete') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Card v-if="props.contextBase.can_update" class="rounded-[2rem]">
            <CardHeader>
                <CardTitle>{{ trans('Base details') }}</CardTitle>
                <CardDescription>
                    {{
                        trans(
                            'Update the name, description and color of this base.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Form
                    v-bind="
                        ContextBaseController.update.form(props.contextBase.id)
                    "
                    :options="{ preserveScroll: true }"
                    class="flex max-w-xl flex-col gap-6"
                    v-slot="{ errors, processing }"
                >
                    <ContextBaseFields
                        :colors="colors"
                        :errors="errors"
                        :context-base="props.contextBase"
                        id-prefix="edit-context-base"
                    />
                    <div>
                        <Button
                            type="submit"
                            :disabled="processing"
                            data-test="update-context-base-button"
                        >
                            <Spinner v-if="processing" />
                            {{ trans('Save changes') }}
                        </Button>
                    </div>
                </Form>
            </CardContent>
        </Card>

        <Card v-if="props.contextBase.can_delete" class="rounded-[2rem]">
            <CardHeader>
                <CardTitle>{{ trans('Delete context base') }}</CardTitle>
                <CardDescription>
                    {{
                        trans(
                            'Once a context base is deleted, all of its data will be permanently deleted.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Dialog>
                    <DialogTrigger as-child>
                        <Button
                            variant="destructive"
                            data-test="delete-context-base-button"
                        >
                            {{ trans('Delete context base') }}
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <Form
                            v-bind="
                                ContextBaseController.destroy.form(
                                    props.contextBase.id,
                                )
                            "
                            class="flex flex-col gap-6"
                            v-slot="{ processing }"
                        >
                            <DialogHeader>
                                <DialogTitle>{{
                                    trans('Delete context base')
                                }}</DialogTitle>
                                <DialogDescription>
                                    {{
                                        trans(
                                            'Are you sure you want to delete :name? This action cannot be undone.',
                                            { name: props.contextBase.name },
                                        )
                                    }}
                                </DialogDescription>
                            </DialogHeader>
                            <DialogFooter class="gap-2">
                                <DialogClose as-child>
                                    <Button type="button" variant="secondary">{{
                                        trans('Cancel')
                                    }}</Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    :disabled="processing"
                                    data-test="confirm-delete-context-base-button"
                                >
                                    <Spinner v-if="processing" />
                                    {{ trans('Delete context base') }}
                                </Button>
                            </DialogFooter>
                        </Form>
                    </DialogContent>
                </Dialog>
            </CardContent>
        </Card>
    </PageContainer>
</template>
