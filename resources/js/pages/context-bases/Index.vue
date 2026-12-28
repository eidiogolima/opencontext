<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowUpRight, Library } from '@lucide/vue';
import ContextBaseController from '@/actions/App/Http/Controllers/ContextBases/ContextBaseController';
import PaginationControls from '@/components/admin/PaginationControls.vue';
import CreateContextBaseDialog from '@/components/context-bases/CreateContextBaseDialog.vue';
import Heading from '@/components/Heading.vue';
import PageContainer from '@/components/PageContainer.vue';
import { contextBaseColorHex } from '@/lib/contextBaseColors';
import { formatLongDate } from '@/lib/formatters';
import { trans } from '@/lib/translation';
import { index } from '@/routes/context-bases';
import type { PaginatedResource } from '@/types';
import type { ContextBase, ContextBaseColor } from '@/types/context-base';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Context bases', href: index() }],
    },
});

defineProps<{
    contextBases: PaginatedResource<ContextBase>;
    colors: ContextBaseColor[];
}>();
</script>

<template>
    <Head :title="trans('Context bases')" />

    <PageContainer>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <Heading
                :title="trans('Context bases')"
                :description="
                    trans('Your collections of knowledge for AI agents.')
                "
            />
            <CreateContextBaseDialog :colors="colors" />
        </div>

        <div
            v-if="contextBases.data.length"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >
            <Link
                v-for="base in contextBases.data"
                :key="base.id"
                :href="ContextBaseController.show.url(base.id)"
                class="group flex min-h-48 flex-col justify-between rounded-[2rem] p-6 text-[#1a1a1a] transition-transform hover:-translate-y-0.5"
                :style="{ backgroundColor: contextBaseColorHex[base.color] }"
                data-test="context-base-card"
            >
                <div class="flex items-start justify-between">
                    <span
                        class="flex size-10 items-center justify-center rounded-full bg-[#1a1a1a]/10"
                    >
                        <Library class="size-5" />
                    </span>
                    <ArrowUpRight
                        class="size-5 opacity-60 transition-opacity group-hover:opacity-100"
                    />
                </div>
                <div class="mt-6">
                    <h2
                        class="truncate text-2xl font-semibold tracking-tighter"
                    >
                        {{ base.name }}
                    </h2>
                    <p class="mt-1 line-clamp-2 text-sm font-medium opacity-70">
                        {{ base.description || trans('No description') }}
                    </p>
                    <p
                        v-if="base.created_at"
                        class="mt-4 font-mono text-[11px] font-bold tracking-wider uppercase opacity-60"
                    >
                        {{
                            trans('Created :date', {
                                date: formatLongDate(base.created_at.slice(0, 10)),
                            })
                        }}
                    </p>
                </div>
            </Link>
        </div>

        <div
            v-else
            class="flex flex-col items-center gap-3 rounded-[2rem] border border-dashed px-6 py-16 text-center"
        >
            <span
                class="flex size-12 items-center justify-center rounded-full bg-[#d6adf2] text-[#1a1a1a]"
            >
                <Library class="size-6" />
            </span>
            <h2 class="text-xl font-semibold tracking-tight">
                {{ trans('No context bases yet') }}
            </h2>
            <p class="max-w-md text-sm text-muted-foreground">
                {{
                    trans(
                        'Create your first base to start organizing context for your agents.',
                    )
                }}
            </p>
        </div>

        <PaginationControls :paginator="contextBases" />
    </PageContainer>
</template>
