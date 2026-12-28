<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { BookOpen, Quote, Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import PageContainer from '@/components/PageContainer.vue';
import { trans } from '@/lib/translation';
import { dashboard } from '@/routes';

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

// Sample data only: sources, agents and queries are not built yet.
const stats = [
    {
        label: 'Queries',
        value: '1,284',
        note: '+18% vs last month',
        card: 'bg-[#d6adf2]',
        bars: [30, 45, 38, 60, 52, 75, 90],
    },
    {
        label: 'Active sources',
        value: '12',
        note: '3 syncing now',
        card: 'bg-[#5fc788]',
        bars: [40, 40, 55, 55, 70, 70, 85],
    },
    {
        label: 'Cited accuracy',
        value: '96%',
        note: 'Answers with a source',
        card: 'bg-[#ff9412]',
        bars: [80, 85, 82, 90, 92, 94, 96],
    },
];

const series = [
    22, 30, 26, 41, 38, 52, 47, 60, 55, 72, 66, 80, 74, 69, 85, 78, 92, 88, 101,
    96, 110, 104, 98, 115, 121, 112, 128, 124, 136, 142,
];

const chart = computed(() => {
    const width = 600;
    const height = 180;
    const max = Math.max(...series) * 1.1;
    const step = width / (series.length - 1);
    const points = series.map((value, index) => ({
        x: index * step,
        y: height - (value / max) * height,
    }));
    const line = points
        .map((point, index) => `${index === 0 ? 'M' : 'L'}${point.x},${point.y}`)
        .join(' ');

    return { width, height, line, area: `${line} L${width},${height} L0,${height} Z` };
});

const agents = [
    { name: 'Claude', queries: 512, color: '#d6adf2' },
    { name: 'Codex', queries: 341, color: '#5fc788' },
    { name: 'Gemini', queries: 258, color: '#74b9ff' },
    { name: 'Cursor', queries: 173, color: '#ff9412' },
];
const maxAgentQueries = Math.max(...agents.map((agent) => agent.queries));

const sources = [
    { name: 'GitHub', detail: 'Repositories and issues', status: 'Synced', time: '2 min ago' },
    { name: 'Notion', detail: 'Docs and wikis', status: 'Synced', time: '12 min ago' },
    { name: 'Google Drive', detail: 'Documents', status: 'Syncing', time: '1 h ago' },
    { name: 'Slack', detail: 'Team channels', status: 'Synced', time: '3 h ago' },
];

const activity = [
    { agent: 'Claude', question: 'How do we deploy the API?', source: 'Notion', time: '2 min ago' },
    { agent: 'Codex', question: 'Where is billing handled?', source: 'GitHub', time: '9 min ago' },
    { agent: 'Gemini', question: 'What did we decide about pricing?', source: 'Slack', time: '24 min ago' },
    { agent: 'Cursor', question: 'Which service owns notifications?', source: 'GitHub', time: '1 h ago' },
];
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
                    {{ trans('Your agents are in sync.') }}
                </p>
            </div>
            <span
                class="rounded-full border px-3 py-1 font-mono text-[11px] font-bold tracking-wider text-muted-foreground uppercase"
            >
                {{ trans('Sample data') }}
            </span>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div
                v-for="stat in stats"
                :key="stat.label"
                class="flex flex-col justify-between rounded-[2rem] p-6 text-[#1a1a1a]"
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
                            :style="{ height: bar + '%' }"
                        />
                    </div>
                </div>
                <div class="mt-8">
                    <div class="text-6xl font-semibold tracking-tighter">
                        {{ stat.value }}
                    </div>
                    <div class="mt-1 text-sm font-medium opacity-70">
                        {{ trans(stat.note) }}
                    </div>
                </div>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="rounded-[2rem] border bg-card p-6 lg:col-span-2">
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
                    <path
                        :d="chart.line"
                        fill="none"
                        stroke="#d6adf2"
                        stroke-width="2.5"
                        stroke-linejoin="round"
                        vector-effect="non-scaling-stroke"
                    />
                </svg>
            </div>

            <div class="rounded-[2rem] border bg-card p-6">
                <h2 class="mb-6 text-xl font-semibold tracking-tight">
                    {{ trans('Most active agents') }}
                </h2>
                <ul class="space-y-5">
                    <li v-for="agent in agents" :key="agent.name">
                        <div class="mb-2 flex items-center justify-between text-sm">
                            <span class="font-medium">{{ agent.name }}</span>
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
                                    backgroundColor: agent.color,
                                }"
                            />
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-[2rem] border bg-card p-6">
                <h2 class="mb-4 text-xl font-semibold tracking-tight">
                    {{ trans('Connected sources') }}
                </h2>
                <ul class="divide-y divide-white/10">
                    <li
                        v-for="source in sources"
                        :key="source.name"
                        class="flex items-center gap-4 py-3"
                    >
                        <span
                            class="flex size-10 items-center justify-center rounded-full bg-[#262628]"
                        >
                            <BookOpen class="size-4 text-[#d6adf2]" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="font-medium">{{ source.name }}</div>
                            <div class="truncate text-sm text-muted-foreground">
                                {{ trans(source.detail) }}
                            </div>
                        </div>
                        <div class="text-right">
                            <div
                                class="font-mono text-[11px] font-bold tracking-wider uppercase"
                                :class="
                                    source.status === 'Synced'
                                        ? 'text-[#5fc788]'
                                        : 'text-[#ff9412]'
                                "
                            >
                                {{ trans(source.status) }}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {{ trans(source.time) }}
                            </div>
                        </div>
                    </li>
                </ul>
            </div>

            <div class="rounded-[2rem] border bg-card p-6">
                <h2 class="mb-4 text-xl font-semibold tracking-tight">
                    {{ trans('Recent activity') }}
                </h2>
                <ul class="divide-y divide-white/10">
                    <li
                        v-for="item in activity"
                        :key="item.question"
                        class="flex items-start gap-4 py-3"
                    >
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#262628]"
                        >
                            <Quote class="size-4 text-[#ff9412]" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="font-medium">
                                {{ trans(item.question) }}
                            </div>
                            <div class="text-sm text-muted-foreground">
                                {{ item.agent }} ·
                                {{ trans('cited :source', { source: item.source }) }}
                            </div>
                        </div>
                        <span class="text-xs text-muted-foreground">
                            {{ trans(item.time) }}
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </PageContainer>
</template>
