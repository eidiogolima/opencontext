<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BookOpen, Quote, Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import ContextBaseController from '@/actions/App/Http/Controllers/ContextBases/ContextBaseController';
import PageContainer from '@/components/PageContainer.vue';
import { contextBaseColorHex } from '@/lib/contextBaseColors';
import type { ContextBaseColor } from '@/types/context-base';
import { currentLanguageTag, trans } from '@/lib/translation';
import { dashboard } from '@/routes';
import { index as apiTokens } from '@/routes/api-tokens';
import { index as contextBasesIndex } from '@/routes/context-bases';

type Day = { date: string; total: number; hits: number };

const props = defineProps<{
    stats: {
        queries: { value: number; previous: number; bars: number[] };
        sources: {
            value: number;
            documents: number;
            pending: number;
            failed: number;
            bars: number[];
        };
        answered: { value: number | null; bars: number[] };
    };
    series: Day[];
    agents: {
        name: string;
        queries: number;
        channel: string;
        last_used_at: string | null;
    }[];
    sources: {
        id: number;
        name: string;
        color: string;
        documents: number;
        chunks: number;
        pending: number;
        failed: number;
        last_indexed_at: string | null;
    }[];
    activity: {
        id: number;
        agent: string;
        channel: string;
        query: string;
        source: string | null;
        results: number;
        at: string | null;
    }[];
    totals: { bases: number; tokens: number };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const page = usePage();
const firstName = computed(
    () => String(page.props.auth.user.name ?? '').split(' ')[0],
);

const greeting = computed(() => {
    const hour = new Date().getHours();

    if (hour < 12) {
        return trans('Good morning');
    }

    return hour < 18 ? trans('Good afternoon') : trans('Good evening');
});

const subtitle = computed(() => {
    if (props.stats.queries.value > 0) {
        return trans('Your agents are in sync.');
    }

    return props.totals.bases === 0
        ? trans('Create a context base to get started.')
        : trans('No queries yet. Connect an agent to see it here.');
});

function relativeTime(iso: string | null): string {
    if (iso === null) {
        return '';
    }

    const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);
    const formatter = new Intl.RelativeTimeFormat(currentLanguageTag(), {
        numeric: 'auto',
    });
    const units: [Intl.RelativeTimeFormatUnit, number][] = [
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
    ];

    for (const [unit, size] of units) {
        if (Math.abs(seconds) >= size) {
            return formatter.format(Math.round(seconds / size), unit);
        }
    }

    return formatter.format(Math.min(seconds, 0), 'second');
}

const queriesNote = computed(() => {
    const { value, previous } = props.stats.queries;

    if (previous === 0) {
        return trans('Last 30 days');
    }

    const change = Math.round(((value - previous) / previous) * 100);

    return trans(':change% vs previous 30 days', {
        change: (change > 0 ? '+' : '') + change,
    });
});

const sourcesNote = computed(() => {
    const { pending, failed, documents } = props.stats.sources;

    if (pending > 0) {
        return trans(':count waiting to be indexed', { count: pending });
    }

    if (failed > 0) {
        return trans(':count failed to index', { count: failed });
    }

    return trans(':count documents in total', { count: documents });
});

const cards = computed(() => [
    {
        label: 'Queries',
        value: props.stats.queries.value.toLocaleString(currentLanguageTag()),
        note: queriesNote.value,
        card: 'bg-[#d6adf2]',
        bars: props.stats.queries.bars,
    },
    {
        label: 'Active sources',
        value: String(props.stats.sources.value),
        note: sourcesNote.value,
        card: 'bg-[#5fc788]',
        bars: props.stats.sources.bars,
    },
    {
        label: 'Answered queries',
        value:
            props.stats.answered.value === null
                ? '-'
                : props.stats.answered.value + '%',
        note: trans('Searches that found a source'),
        card: 'bg-[#ff9412]',
        bars: props.stats.answered.bars,
    },
]);

function barHeights(bars: number[]): number[] {
    const max = Math.max(...bars, 1);

    return bars.map((bar) => Math.max(8, (bar / max) * 100));
}

const chart = computed(() => {
    const width = 600;
    const height = 180;
    const values = props.series.map((day) => day.total);
    const max = Math.max(...values, 1) * 1.1;
    const step = width / Math.max(values.length - 1, 1);
    const points = values.map((value, index) => ({
        x: index * step,
        y: height - (value / max) * height,
    }));
    const line = points
        .map((point, index) => `${index === 0 ? 'M' : 'L'}${point.x},${point.y}`)
        .join(' ');

    return {
        width,
        height,
        line,
        area: `${line} L${width},${height} L0,${height} Z`,
        empty: values.every((value) => value === 0),
    };
});

function shortDate(date: string): string {
    return new Intl.DateTimeFormat(currentLanguageTag(), {
        day: 'numeric',
        month: 'short',
    }).format(new Date(`${date}T12:00:00`));
}

const palette = ['#d6adf2', '#5fc788', '#74b9ff', '#ff9412', '#ff7a7a'];
const maxAgentQueries = computed(() =>
    Math.max(...props.agents.map((agent) => agent.queries), 1),
);

function channelLabel(channel: string): string {
    return channel === 'mcp'
        ? 'MCP'
        : channel === 'api'
          ? 'API'
          : trans('Web app');
}

function sourceStatus(source: (typeof props.sources)[number]): {
    label: string;
    tone: string;
} {
    if (source.failed > 0) {
        return { label: trans('Needs attention'), tone: 'text-[#ff7a7a]' };
    }

    if (source.pending > 0) {
        return { label: trans('Indexing'), tone: 'text-[#ff9412]' };
    }

    return source.documents === 0
        ? { label: trans('Empty'), tone: 'text-muted-foreground' }
        : { label: trans('Synced'), tone: 'text-[#5fc788]' };
}
</script>

<template>
    <Head :title="trans('Dashboard')" />

    <PageContainer class="gap-8 md:gap-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1
                    class="text-4xl font-semibold tracking-tighter md:text-6xl"
                >
                    {{ greeting }}, {{ firstName }}.
                </h1>
                <p
                    class="mt-1 text-4xl font-semibold tracking-tighter text-muted-foreground md:text-6xl"
                >
                    {{ subtitle }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div
                v-for="stat in cards"
                :key="stat.label"
                class="flex min-w-0 flex-col justify-between rounded-[2rem] p-6 text-[#1a1a1a]"
                :class="stat.card"
            >
                <div class="flex items-start justify-between">
                    <span
                        class="font-mono text-[11px] font-bold tracking-wider uppercase"
                    >
                        {{ trans(stat.label) }}
                    </span>
                    <div class="flex h-10 items-end gap-1">
                        <span
                            v-for="(bar, index) in stat.bars"
                            :key="index"
                            class="w-1.5 rounded-full bg-[#1a1a1a]/30"
                            :style="{ height: barHeights(stat.bars)[index] + '%' }"
                        />
                    </div>
                </div>
                <div class="mt-8">
                    <div class="text-6xl font-semibold tracking-tighter">
                        {{ stat.value }}
                    </div>
                    <div class="mt-1 text-sm font-medium opacity-70">
                        {{ stat.note }}
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="min-w-0 rounded-[2rem] border bg-card p-4 sm:p-6 lg:col-span-2">
                <div class="mb-6 flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight">
                            {{ trans('Agent queries') }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ trans('Last 30 days') }}
                        </p>
                    </div>
                    <Sparkles class="size-5 text-[#d6adf2]" />
                </div>
                <svg
                    :viewBox="`0 0 ${chart.width} ${chart.height}`"
                    preserveAspectRatio="none"
                    class="h-48 w-full"
                    role="img"
                    :aria-label="trans('Agent queries')"
                >
                    <defs>
                        <linearGradient id="oc-area" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#d6adf2" stop-opacity="0.35" />
                            <stop offset="100%" stop-color="#d6adf2" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    <path :d="chart.area" fill="url(#oc-area)" />
                    <rect
                        v-for="(day, index) in series"
                        :key="day.date"
                        :x="(index / series.length) * chart.width"
                        y="0"
                        :width="chart.width / series.length"
                        :height="chart.height"
                        fill="transparent"
                    >
                        <title>{{ shortDate(day.date) }}: {{ day.total }}</title>
                    </rect>
                    <path
                        :d="chart.line"
                        fill="none"
                        stroke="#d6adf2"
                        stroke-width="2.5"
                        stroke-linejoin="round"
                        vector-effect="non-scaling-stroke"
                    />
                </svg>
                <div
                    class="mt-2 flex justify-between text-xs text-muted-foreground"
                >
                    <span>{{ shortDate(series[0].date) }}</span>
                    <span v-if="chart.empty">
                        {{ trans('No queries in this period.') }}
                    </span>
                    <span>{{ shortDate(series[series.length - 1].date) }}</span>
                </div>
            </div>

            <div class="min-w-0 rounded-[2rem] border bg-card p-4 sm:p-6">
                <h2 class="mb-6 text-xl font-semibold tracking-tight">
                    {{ trans('Most active agents') }}
                </h2>
                <div v-if="agents.length === 0" class="text-sm text-muted-foreground">
                    {{ trans('No agent has queried your bases yet.') }}
                    <Link
                        :href="apiTokens()"
                        class="font-medium text-[#d6adf2] underline-offset-4 hover:underline"
                    >
                        {{ trans('Create an API token') }}
                    </Link>
                </div>
                <ul v-else class="space-y-5">
                    <li v-for="(agent, index) in agents" :key="agent.name + agent.channel">
                        <div class="mb-2 flex items-center justify-between text-sm">
                            <span class="font-medium">
                                {{ agent.name }}
                                <span class="ml-1 font-mono text-[10px] text-muted-foreground uppercase">
                                    {{ channelLabel(agent.channel) }}
                                </span>
                            </span>
                            <span class="font-mono text-muted-foreground">
                                {{ agent.queries }}
                            </span>
                        </div>
                        <div class="h-2 rounded-full bg-white/10">
                            <div
                                class="h-2 rounded-full"
                                :style="{
                                    width:
                                        (agent.queries / maxAgentQueries) * 100 +
                                        '%',
                                    backgroundColor: palette[index % palette.length],
                                }"
                            />
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div class="min-w-0 rounded-[2rem] border bg-card p-4 sm:p-6">
                <h2 class="mb-4 text-xl font-semibold tracking-tight">
                    {{ trans('Connected sources') }}
                </h2>
                <div v-if="sources.length === 0" class="text-sm text-muted-foreground">
                    {{ trans('You have no context bases yet.') }}
                    <Link
                        :href="contextBasesIndex()"
                        class="font-medium text-[#d6adf2] underline-offset-4 hover:underline"
                    >
                        {{ trans('Create a base') }}
                    </Link>
                </div>
                <ul v-else class="divide-y divide-white/10">
                    <li v-for="source in sources" :key="source.id">
                        <Link
                            :href="ContextBaseController.show.url(source.id)"
                            class="flex items-center gap-4 py-3"
                        >
                            <span
                                class="flex size-10 items-center justify-center rounded-full bg-[#262628]"
                            >
                                <BookOpen
                                    class="size-4"
                                    :style="{ color: contextBaseColorHex[source.color as ContextBaseColor] }"
                                />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-medium">{{ source.name }}</div>
                                <div class="truncate text-sm text-muted-foreground">
                                    {{ trans(':documents documents · :chunks passages', { documents: source.documents, chunks: source.chunks }) }}
                                </div>
                            </div>
                            <div class="text-right">
                                <div
                                    class="font-mono text-[11px] font-bold tracking-wider uppercase"
                                    :class="sourceStatus(source).tone"
                                >
                                    {{ sourceStatus(source).label }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ relativeTime(source.last_indexed_at) }}
                                </div>
                            </div>
                        </Link>
                    </li>
                </ul>
            </div>

            <div class="min-w-0 rounded-[2rem] border bg-card p-4 sm:p-6">
                <h2 class="mb-4 text-xl font-semibold tracking-tight">
                    {{ trans('Recent activity') }}
                </h2>
                <div v-if="activity.length === 0" class="text-sm text-muted-foreground">
                    {{ trans('Searches by you and your agents will show up here.') }}
                </div>
                <ul v-else class="divide-y divide-white/10">
                    <li
                        v-for="item in activity"
                        :key="item.id"
                        class="flex items-start gap-4 py-3"
                    >
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#262628]"
                        >
                            <Quote class="size-4 text-[#ff9412]" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-medium">{{ item.query }}</div>
                            <div class="truncate text-sm text-muted-foreground">
                                {{ item.agent }} ·
                                {{
                                    item.source
                                        ? trans('cited :source', { source: item.source })
                                        : trans('no result')
                                }}
                            </div>
                        </div>
                        <span class="shrink-0 text-xs whitespace-nowrap text-muted-foreground">
                            {{ relativeTime(item.at) }}
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </PageContainer>
</template>
