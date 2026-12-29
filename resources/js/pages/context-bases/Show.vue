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
    FolderInput,
    MoreHorizontal,
    Pencil,
    RefreshCw,
    Search,
    Sparkles,
    Trash2,
    Upload,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ContextBaseController from '@/actions/App/Http/Controllers/ContextBases/ContextBaseController';
import ContextNodeController from '@/actions/App/Http/Controllers/ContextNodes/ContextNodeController';
import ContextSearchController from '@/actions/App/Http/Controllers/Rag/ContextSearchController';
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
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { contextBaseColorHex } from '@/lib/contextBaseColors';
import { trans } from '@/lib/translation';
import { index } from '@/routes/context-bases';
import type {
    ContextBase,
    ContextBaseColor,
    ContextNode,
    RagStats,
    SearchResult,
} from '@/types/context-base';

const props = defineProps<{
    contextBase: ContextBase;
    colors: ContextBaseColor[];
    nodes: ContextNode[];
    folders: { id: number; parent_id: number | null; name: string }[];
    folderId: number | null;
    breadcrumbs: { id: number; name: string }[];
    rag: RagStats;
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

const moving = ref<ContextNode | null>(null);
const moveOpen = ref(false);
const moveTarget = ref<string>('');
const draggingId = ref<number | null>(null);
const dropOver = ref<number | 'root' | null>(null);

function folderLabel(id: number): string {
    const names: string[] = [];
    let current = props.folders.find((folder) => folder.id === id);

    for (let guard = 0; current && guard < 50; guard++) {
        names.unshift(current.name);
        const parent: number | null = current.parent_id;
        current = parent === null ? undefined : props.folders.find((folder) => folder.id === parent);
    }

    return names.join(' / ');
}

function isInside(folderId: number, ancestorId: number): boolean {
    let current: number | null = folderId;

    for (let guard = 0; current !== null && guard < 50; guard++) {
        if (current === ancestorId) {
            return true;
        }

        current = props.folders.find((folder) => folder.id === current)?.parent_id ?? null;
    }

    return false;
}

const moveOptions = computed(() =>
    props.folders
        .filter((folder) => !moving.value || !isInside(folder.id, moving.value.id))
        .map((folder) => ({ id: folder.id, label: folderLabel(folder.id) }))
        .sort((a, b) => a.label.localeCompare(b.label)),
);

function startMove(node: ContextNode) {
    moving.value = node;
    moveTarget.value = node.parent_id === null ? '' : String(node.parent_id);
    moveOpen.value = true;
}

function moveNode(node: ContextNode, parentId: number | null) {
    if (node.parent_id === parentId || node.id === parentId) {
        return;
    }

    router.put(
        ContextNodeController.move.url({
            context_base: baseId,
            context_node: node.id,
        }),
        { parent_id: parentId },
        { preserveScroll: true },
    );
}

function confirmMove() {
    if (moving.value) {
        moveNode(moving.value, moveTarget.value === '' ? null : Number(moveTarget.value));
    }

    moveOpen.value = false;
}

function onDragStartNode(event: DragEvent, node: ContextNode) {
    draggingId.value = node.id;

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(node.id));
    }
}

function onDragOverTarget(event: DragEvent, target: number | 'root') {
    if (draggingId.value === null || target === draggingId.value) {
        return;
    }

    event.preventDefault();
    dropOver.value = target;
}

function onDropTarget(target: number | 'root') {
    const node = props.nodes.find((item) => item.id === draggingId.value);

    draggingId.value = null;
    dropOver.value = null;

    if (node) {
        moveNode(node, target === 'root' ? null : target);
    }
}

function endDragNode() {
    draggingId.value = null;
    dropOver.value = null;
}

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

const searchQuery = ref('');
const searching = ref(false);
const searched = ref(false);
const searchFailed = ref(false);
const searchMode = ref<'keyword' | 'hybrid'>('keyword');
const results = ref<SearchResult[]>([]);

async function runSearch() {
    const q = searchQuery.value.trim();

    if (q === '') {
        return;
    }

    searching.value = true;
    searchFailed.value = false;

    try {
        const response = await fetch(
            ContextSearchController.search.url(
                { context_base: baseId },
                { query: { q } },
            ),
            {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            },
        );

        if (!response.ok) {
            throw new Error('search failed');
        }

        const data = await response.json();
        results.value = data.results;
        searchMode.value = data.mode;
        searched.value = true;
    } catch {
        searchFailed.value = true;
    } finally {
        searching.value = false;
    }
}

function reindex() {
    router.post(
        ContextSearchController.reindex.url({ context_base: baseId }),
        {},
        { preserveScroll: true },
    );
}

function statusLabel(status: ContextNode['index_status']): string {
    return {
        pending: trans('Indexing'),
        indexed: trans('Searchable'),
        failed: trans('Not indexed'),
        unsupported: trans('Not searchable'),
    }[status ?? 'pending'];
}

function statusClass(status: ContextNode['index_status']): string {
    return status === 'indexed'
        ? 'bg-[#5fc788]/15 text-[#5fc788]'
        : status === 'failed'
          ? 'bg-destructive/15 text-destructive'
          : 'bg-muted text-muted-foreground';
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
                        :class="{
                            'font-medium text-foreground': folderId === null,
                            'bg-muted ring-2 ring-[#d6adf2]': dropOver === 'root',
                        }"
                        @dragover="onDragOverTarget($event, 'root')"
                        @dragleave="dropOver = null"
                        @drop.prevent="onDropTarget('root')"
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
                                'bg-muted ring-2 ring-[#d6adf2]': dropOver === crumb.id,
                            }"
                            @dragover="onDragOverTarget($event, crumb.id)"
                            @dragleave="dropOver = null"
                            @drop.prevent="onDropTarget(crumb.id)"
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
                    :class="{
                        'opacity-40': draggingId === node.id,
                        'ring-2 ring-[#d6adf2]': dropOver === node.id,
                    }"
                    :draggable="props.contextBase.can_update"
                    data-test="context-node"
                    @dragstart="onDragStartNode($event, node)"
                    @dragend="endDragNode"
                    @dragover="node.type === 'folder' ? onDragOverTarget($event, node.id) : undefined"
                    @dragleave="dropOver = null"
                    @drop.prevent="node.type === 'folder' ? onDropTarget(node.id) : undefined"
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
                    <span
                        v-if="node.type !== 'folder' && node.index_status"
                        class="hidden shrink-0 rounded-full px-2.5 py-0.5 text-xs sm:inline"
                        :class="statusClass(node.index_status)"
                        :title="node.index_error ?? undefined"
                        data-test="node-index-status"
                    >
                        {{ statusLabel(node.index_status) }}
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
                            <DropdownMenuItem @select="startMove(node)">
                                <FolderInput />
                                {{ trans('Move') }}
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

        <Card class="rounded-[2rem]" data-test="context-search">
            <CardHeader>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex flex-col gap-1.5">
                        <CardTitle class="flex items-center gap-2">
                            <Sparkles class="size-5" />
                            {{ trans('Search and RAG') }}
                        </CardTitle>
                        <CardDescription>
                            {{
                                trans(
                                    'Everything in this base is split into passages that agents can retrieve through the API.',
                                )
                            }}
                        </CardDescription>
                    </div>
                    <Button
                        v-if="props.contextBase.can_update"
                        variant="secondary"
                        class="rounded-full"
                        data-test="reindex-button"
                        @click="reindex"
                    >
                        <RefreshCw />
                        {{ trans('Reindex') }}
                    </Button>
                </div>
            </CardHeader>
            <CardContent class="flex flex-col gap-4">
                <p class="text-sm text-muted-foreground">
                    {{
                        trans(':indexed of :documents documents searchable, :chunks passages.', {
                            indexed: String(rag.indexed),
                            documents: String(rag.documents),
                            chunks: String(rag.chunks),
                        })
                    }}
                    {{
                        rag.semantic
                            ? trans('Semantic search is on.')
                            : trans('Keyword search only: add an embeddings key to enable semantic search.')
                    }}
                </p>

                <form class="flex gap-2" @submit.prevent="runSearch">
                    <Input
                        v-model="searchQuery"
                        class="h-11 rounded-full px-5"
                        :placeholder="trans('Ask something about this base...')"
                        data-test="context-search-input"
                    />
                    <Button
                        type="submit"
                        class="h-11 rounded-full"
                        :disabled="searching || searchQuery.trim() === ''"
                        data-test="context-search-button"
                    >
                        <Spinner v-if="searching" />
                        <Search v-else />
                        {{ trans('Search') }}
                    </Button>
                </form>

                <p v-if="searchFailed" class="text-sm text-destructive">
                    {{ trans('Search failed. Try again.') }}
                </p>

                <p
                    v-else-if="searched && results.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    {{ trans('No passages found.') }}
                </p>

                <ul v-if="results.length > 0" class="flex flex-col gap-3">
                    <li
                        v-for="(result, index) in results"
                        :key="`${result.document.id}-${result.position}-${index}`"
                        class="rounded-2xl border bg-background/50 p-4"
                        data-test="context-search-result"
                    >
                        <div
                            class="mb-2 flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                        >
                            <a
                                :href="result.url"
                                :target="result.document.type === 'file' ? '_blank' : undefined"
                                class="font-medium text-foreground hover:underline"
                            >
                                {{ result.document.name }}
                            </a>
                            <span v-if="result.heading">· {{ result.heading }}</span>
                        </div>
                        <p class="text-sm whitespace-pre-line">
                            {{ result.content }}
                        </p>
                    </li>
                </ul>
            </CardContent>
        </Card>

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
        <Dialog v-model:open="moveOpen">
            <DialogContent>
                <form class="flex flex-col gap-6" @submit.prevent="confirmMove">
                    <DialogHeader>
                        <DialogTitle>{{ trans('Move') }}</DialogTitle>
                        <DialogDescription>
                            {{ trans('Choose the folder for :name.', { name: moving?.name ?? '' }) }}
                        </DialogDescription>
                    </DialogHeader>
                    <select
                        v-model="moveTarget"
                        class="h-11 w-full rounded-full border bg-background px-4 text-sm"
                        data-test="move-target-select"
                    >
                        <option value="">{{ trans('All files') }}</option>
                        <option
                            v-for="option in moveOptions"
                            :key="option.id"
                            :value="String(option.id)"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button type="button" variant="secondary">{{
                                trans('Cancel')
                            }}</Button>
                        </DialogClose>
                        <Button type="submit" data-test="confirm-move-node-button">
                            {{ trans('Move') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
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
