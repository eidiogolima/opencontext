<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Check, Loader } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import ContextBaseController from '@/actions/App/Http/Controllers/ContextBases/ContextBaseController';
import ContextNodeController from '@/actions/App/Http/Controllers/ContextNodes/ContextNodeController';
import BlockEditor from '@/components/context-bases/BlockEditor.vue';
import PageContainer from '@/components/PageContainer.vue';
import { trans } from '@/lib/translation';
import { index } from '@/routes/context-bases';
import type {
    ContextBase,
    ContextBlock,
    ContextPage,
} from '@/types/context-base';

const props = defineProps<{
    contextBase: ContextBase;
    page: ContextPage;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Context bases', href: index() }],
    },
});

const name = ref(props.page.name);
const blocks = ref<ContextBlock[]>(
    props.page.content.length > 0
        ? props.page.content
        : [{ id: 'first', type: 'paragraph', text: '', checked: false }],
);
const status = ref<'saved' | 'saving' | 'dirty' | 'error'>('saved');

let timer: ReturnType<typeof setTimeout> | null = null;

const backUrl = ContextBaseController.show.url(
    { context_base: props.contextBase.id },
    props.page.parent_id === null
        ? undefined
        : { query: { folder: props.page.parent_id } },
);

function save() {
    if (timer) {
        clearTimeout(timer);
        timer = null;
    }

    status.value = 'saving';

    router.put(
        ContextNodeController.content.url({
            context_base: props.contextBase.id,
            context_node: props.page.id,
        }),
        {
            name: name.value.trim() || props.page.name,
            content: blocks.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            only: [],
            onSuccess: () => {
                if (status.value === 'saving') {
                    status.value = 'saved';
                }
            },
            onError: () => {
                status.value = 'error';
            },
        },
    );
}

watch(
    [name, blocks],
    () => {
        status.value = 'dirty';

        if (timer) {
            clearTimeout(timer);
        }

        timer = setTimeout(save, 900);
    },
    { deep: true },
);

onBeforeUnmount(() => {
    if (timer) {
        save();
    }
});
</script>

<template>
    <Head :title="name" />

    <PageContainer size="narrow">
        <div class="flex items-center justify-between gap-3">
            <Link
                :href="backUrl"
                class="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                {{ props.contextBase.name }}
            </Link>

            <span
                class="inline-flex items-center gap-1.5 text-xs text-muted-foreground"
                data-test="save-status"
            >
                <Loader
                    v-if="status === 'saving' || status === 'dirty'"
                    class="size-3.5 animate-spin"
                />
                <Check v-else-if="status === 'saved'" class="size-3.5" />
                <template v-if="status === 'saved'">{{ trans('Saved') }}</template>
                <template v-else-if="status === 'error'">
                    {{ trans('Could not save. Check your connection.') }}
                </template>
                <template v-else>{{ trans('Saving...') }}</template>
            </span>
        </div>

        <input
            v-model="name"
            type="text"
            maxlength="255"
            class="w-full bg-transparent text-4xl font-bold tracking-tight outline-none placeholder:text-muted-foreground/50"
            :placeholder="trans('Untitled')"
            data-test="page-title-input"
        />

        <BlockEditor v-model="blocks" />
    </PageContainer>
</template>
