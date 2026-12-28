<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    BookOpen,
    Bot,
    Check,
    ChevronDown,
    Code,
    GitBranch,
    Gift,
    KeyRound,
    LockKeyhole,
    MessagesSquare,
    Repeat,
    Shuffle,
    Plug,
    SearchCheck,
    Sparkles,
    Ticket,
    Workflow,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { vReveal } from '@/directives/reveal';
import { trans } from '@/lib/translation';
import { dashboard, home, login, register } from '@/routes';

const page = usePage();
const appName = page.props.name;
const isAuthenticated = computed(() => Boolean(page.props.auth.user));
const currentYear = new Date().getFullYear();

const navigationLinks = [
    { href: '#how-it-works', label: trans('How it works') },
    { href: '#features', label: trans('Features') },
    { href: '#free', label: trans('Free') },
    { href: '#faq', label: trans('FAQ') },
];

const sources = [
    { icon: BookOpen, title: trans('Docs and wikis') },
    { icon: GitBranch, title: trans('Code repositories') },
    { icon: Ticket, title: trans('Tickets and tasks') },
    { icon: MessagesSquare, title: trans('Team conversations') },
];

const agents = ['Claude', 'Codex', 'Gemini', 'Grok', 'Cursor', 'MCP'];
const marqueeAgents = [...agents, ...agents, ...agents, ...agents];

const activeSource = ref(0);
const answeredCount = ref(0);
let flowTimer: ReturnType<typeof setInterval> | null = null;

const advanceFlow = (): void => {
    activeSource.value = (activeSource.value + 1) % sources.length;
    answeredCount.value += 1;
};

onMounted(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    flowTimer = setInterval(advanceFlow, 1800);
});

onBeforeUnmount(() => {
    if (flowTimer !== null) {
        clearInterval(flowTimer);
    }
});

const problems = [
    {
        icon: AlertTriangle,
        title: trans('Agents guess'),
        description: trans(
            'Without your real context, AI invents answers that sound right and are wrong.',
        ),
    },
    {
        icon: Repeat,
        title: trans('You repeat yourself'),
        description: trans(
            'Every new chat starts from zero, so you paste the same docs again and again.',
        ),
    },
    {
        icon: Shuffle,
        title: trans('Knowledge is scattered'),
        description: trans(
            'Decisions live in tickets, code and chats that no agent can see together.',
        ),
    },
];

const steps = [
    {
        icon: Plug,
        title: trans('Connect your sources'),
        description: trans(
            'Bring in docs, repositories, tickets and conversations in a few clicks.',
        ),
    },
    {
        icon: Workflow,
        title: trans('We organize the context'),
        description: trans(
            'OpenContext keeps everything searchable, up to date and linked together.',
        ),
    },
    {
        icon: Bot,
        title: trans('Every agent uses it'),
        description: trans(
            'Claude, Codex, Gemini and any MCP agent read the same trusted context.',
        ),
    },
];

const features = [
    {
        icon: SearchCheck,
        title: trans('Answers grounded in your data'),
        description: trans(
            'Agents cite the exact source, so you can trust and verify every answer.',
        ),
    },
    {
        icon: Plug,
        title: trans('One context, any agent'),
        description: trans(
            'Switch models whenever you want without rebuilding your knowledge base.',
        ),
    },
    {
        icon: LockKeyhole,
        title: trans('Private by design'),
        description: trans(
            'You decide what each agent can read. Your data is never sold or used to train models.',
        ),
    },
    {
        icon: KeyRound,
        title: trans('Passkeys and 2FA'),
        description: trans(
            'Passwordless sign-in and two-factor authentication protect every account.',
        ),
    },
    {
        icon: Sparkles,
        title: trans('Always fresh'),
        description: trans(
            'Sources sync continuously, so agents never work with outdated information.',
        ),
    },
    {
        icon: Code,
        title: trans('Open source'),
        description: trans(
            'Read the code, self-host it and shape it to your workflow.',
        ),
    },
];

const featureTones = [
    'from-violet-500 to-fuchsia-500',
    'from-sky-500 to-cyan-500',
    'from-emerald-500 to-teal-500',
    'from-amber-500 to-orange-500',
    'from-rose-500 to-pink-500',
    'from-indigo-500 to-violet-500',
];

const stats = [
    { value: '4+', label: trans('Sources connected') },
    { value: '6', label: trans('Agents supported') },
    { value: '0', label: trans('Plans or paywalls') },
    { value: '100%', label: trans('Open source') },
];

const freeBenefits = [
    trans('Unlimited users'),
    trans('Unlimited sources'),
    trans('All features included'),
    trans('Community support'),
];

const frequentlyAskedQuestions = [
    {
        title: trans('What is OpenContext?'),
        description: trans(
            'It is a shared memory for your AI agents: it gathers your docs, code, tickets and chats and serves them as trusted context.',
        ),
    },
    {
        title: trans('Is it really free?'),
        description: trans(
            'Yes. OpenContext is free and open source, with no plans, no limits and no credit card.',
        ),
    },
    {
        title: trans('Which agents does it work with?'),
        description: trans(
            'Any agent that speaks MCP, including Claude, Codex, Gemini, Grok and Cursor.',
        ),
    },
    {
        title: trans('Is my data secure?'),
        description: trans(
            'Yes. You control access per agent, and accounts are protected by passkeys, two-factor authentication and encrypted passwords.',
        ),
    },
];
</script>

<template>
    <Head :title="trans('Welcome')" />

    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header
            class="sticky top-0 z-50 border-b border-border/60 bg-background/70 backdrop-blur-xl"
        >
            <div
                class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-6 px-6"
            >
                <Link
                    :href="home()"
                    class="flex items-center gap-2 font-semibold"
                >
                    <AppLogoIcon class="size-7 fill-current" />
                    {{ appName }}
                </Link>

                <nav class="hidden items-center gap-8 text-sm md:flex">
                    <a
                        v-for="navigationLink in navigationLinks"
                        :key="navigationLink.href"
                        :href="navigationLink.href"
                        class="text-muted-foreground transition-colors hover:text-foreground"
                    >
                        {{ navigationLink.label }}
                    </a>
                </nav>

                <div class="flex items-center gap-2">
                    <LocaleSwitcher />
                    <Button v-if="isAuthenticated" as-child>
                        <Link :href="dashboard()">{{
                            trans('Dashboard')
                        }}</Link>
                    </Button>
                    <template v-else>
                        <Button variant="ghost" as-child>
                            <Link :href="login()">{{ trans('Log in') }}</Link>
                        </Button>
                        <Button as-child>
                            <Link :href="register()">{{
                                trans('Get started')
                            }}</Link>
                        </Button>
                    </template>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <section class="relative overflow-hidden">
                <div
                    class="landing-grid-background absolute inset-x-0 top-0 -z-10 h-[680px] opacity-60"
                />
                <div
                    class="landing-float absolute top-10 left-1/2 -z-10 h-72 w-[36rem] -translate-x-1/2 rounded-full bg-gradient-to-r from-violet-500/25 via-sky-500/20 to-emerald-500/10 blur-3xl"
                />
                <div
                    class="mx-auto flex max-w-6xl flex-col items-center gap-8 px-6 pt-20 pb-16 text-center md:pt-28"
                >
                    <Badge
                        variant="outline"
                        class="landing-hero-item gap-2 bg-background/60 px-3 py-1 backdrop-blur"
                    >
                        <span class="relative flex size-2">
                            <span
                                class="landing-pulse-ring absolute inset-0 rounded-full bg-green-500"
                            />
                            <span
                                class="relative size-2 rounded-full bg-green-500"
                            />
                        </span>
                        {{ trans('Free and open source') }}
                    </Badge>

                    <h1
                        class="landing-hero-item max-w-4xl text-4xl font-semibold tracking-tight text-balance md:text-6xl lg:text-7xl"
                        style="--landing-delay: 100ms"
                    >
                        {{ trans('Give every AI agent the') }}
                        <span class="landing-gradient-text">{{
                            trans('context it needs')
                        }}</span>
                    </h1>

                    <p
                        class="landing-hero-item max-w-2xl text-lg text-balance text-muted-foreground"
                        style="--landing-delay: 200ms"
                    >
                        {{
                            trans(
                                'OpenContext gathers your docs, code, tickets and conversations in one place and serves them to every agent, so they stop guessing and start delivering.',
                            )
                        }}
                    </p>

                    <div
                        class="landing-hero-item flex flex-col gap-3 sm:flex-row"
                        style="--landing-delay: 300ms"
                    >
                        <Button
                            size="lg"
                            class="group shadow-lg shadow-primary/20 transition-all hover:-translate-y-0.5 hover:shadow-xl hover:shadow-primary/25"
                            as-child
                        >
                            <Link
                                :href="
                                    isAuthenticated ? dashboard() : register()
                                "
                            >
                                {{
                                    isAuthenticated
                                        ? trans('Go to dashboard')
                                        : trans('Start for free')
                                }}
                                <ArrowRight
                                    class="transition-transform group-hover:translate-x-1"
                                />
                            </Link>
                        </Button>
                        <Button
                            size="lg"
                            variant="outline"
                            class="bg-background/60 backdrop-blur transition-all hover:-translate-y-0.5"
                            as-child
                        >
                            <a href="#how-it-works">{{
                                trans('See how it works')
                            }}</a>
                        </Button>
                    </div>

                    <p
                        class="landing-hero-item text-sm text-muted-foreground"
                        style="--landing-delay: 380ms"
                    >
                        {{ trans('No credit card. No limits. No plans.') }}
                    </p>

                    <div
                        class="landing-hero-item relative mt-6 w-full max-w-5xl"
                        style="--landing-delay: 450ms"
                    >
                        <div
                            class="absolute -inset-x-4 -bottom-6 -z-10 h-1/2 rounded-full bg-gradient-to-r from-violet-500/20 via-sky-500/20 to-emerald-500/10 blur-3xl"
                        />
                        <div
                            class="rounded-2xl border border-border bg-card/80 p-2 shadow-2xl shadow-black/10 backdrop-blur"
                        >
                            <div class="flex items-center gap-1.5 px-3 py-2">
                                <span
                                    class="size-2.5 rounded-full bg-red-400/70"
                                />
                                <span
                                    class="size-2.5 rounded-full bg-amber-400/70"
                                />
                                <span
                                    class="size-2.5 rounded-full bg-green-400/70"
                                />
                                <span
                                    class="ml-3 text-xs text-muted-foreground"
                                >
                                    {{ appName }}
                                </span>
                            </div>

                            <div
                                class="grid items-center gap-6 rounded-xl border border-border bg-background p-6 text-left md:grid-cols-[1fr_auto_1fr]"
                            >
                                <ul class="flex flex-col gap-2 text-sm">
                                    <li
                                        v-for="(source, index) in sources"
                                        :key="source.title"
                                        :class="[
                                            'flex items-center gap-3 rounded-lg border px-3 py-2.5 transition-all duration-500',
                                            index === activeSource
                                                ? 'border-violet-500/50 bg-violet-500/10 shadow-lg shadow-violet-500/10'
                                                : 'border-border bg-card opacity-70',
                                        ]"
                                    >
                                        <component
                                            :is="source.icon"
                                            class="size-4 shrink-0"
                                        />
                                        <span class="flex-1">{{
                                            source.title
                                        }}</span>
                                        <Check
                                            v-if="index === activeSource"
                                            class="size-4 text-green-500"
                                        />
                                    </li>
                                </ul>

                                <div
                                    class="flex items-center justify-center gap-3 md:flex-col"
                                >
                                    <div
                                        class="relative hidden h-1 w-16 overflow-hidden rounded-full bg-muted md:block"
                                    >
                                        <span
                                            class="landing-flow absolute inset-y-0 left-0 w-1/4 rounded-full bg-gradient-to-r from-violet-500 to-sky-500"
                                        />
                                    </div>
                                    <div
                                        class="landing-glow flex size-16 items-center justify-center rounded-2xl bg-gradient-to-br from-violet-500 via-sky-500 to-emerald-500 text-white shadow-xl"
                                    >
                                        <AppLogoIcon
                                            class="size-8 fill-current"
                                        />
                                    </div>
                                    <div
                                        class="relative hidden h-1 w-16 overflow-hidden rounded-full bg-muted md:block"
                                    >
                                        <span
                                            class="landing-flow absolute inset-y-0 left-0 w-1/4 rounded-full bg-gradient-to-r from-sky-500 to-emerald-500"
                                            style="animation-delay: 0.6s"
                                        />
                                    </div>
                                </div>

                                <div class="flex flex-col gap-2 text-sm">
                                    <div
                                        class="rounded-lg border border-border bg-card p-3"
                                    >
                                        <p
                                            class="mb-1 text-xs text-muted-foreground"
                                        >
                                            {{ agents[answeredCount % 3] }}
                                        </p>
                                        <p>
                                            {{
                                                trans(
                                                    'Answered using your real context',
                                                )
                                            }}
                                            <span
                                                class="landing-caret ml-0.5 inline-block h-4 w-0.5 translate-y-0.5 bg-foreground"
                                            />
                                        </p>
                                    </div>
                                    <p
                                        class="flex items-center gap-2 text-xs text-muted-foreground"
                                    >
                                        <Check class="size-3.5 text-green-500" />
                                        {{
                                            trans('Source: :name', {
                                                name: sources[activeSource]
                                                    .title,
                                            })
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden border-t border-border py-8">
                <p
                    class="mb-6 text-center text-xs tracking-widest text-muted-foreground uppercase"
                >
                    {{ trans('Works with the agents you already use') }}
                </p>
                <div
                    class="relative [mask-image:linear-gradient(to_right,transparent,#000_15%,#000_85%,transparent)]"
                >
                    <div class="landing-marquee flex w-max gap-12">
                        <span
                            v-for="(agent, index) in marqueeAgents"
                            :key="`${agent}-${index}`"
                            class="flex items-center gap-2 text-lg font-medium text-muted-foreground"
                        >
                            <Bot class="size-5" />
                            {{ agent }}
                        </span>
                    </div>
                </div>
            </section>

            <section class="border-t border-border">
                <dl
                    class="mx-auto grid max-w-6xl grid-cols-2 gap-px overflow-hidden px-6 py-10 md:grid-cols-4"
                >
                    <div
                        v-for="(stat, index) in stats"
                        :key="stat.label"
                        v-reveal="index * 80"
                        class="flex flex-col items-center gap-1 py-2 text-center"
                    >
                        <dt class="landing-gradient-text text-4xl font-semibold tracking-tight md:text-5xl">
                            {{ stat.value }}
                        </dt>
                        <dd class="text-sm text-muted-foreground">
                            {{ stat.label }}
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="landing-dots border-t border-border bg-muted/40">
                <div class="mx-auto flex max-w-6xl flex-col gap-12 px-6 py-24">
                    <div
                        v-reveal
                        class="flex flex-col items-center gap-3 text-center"
                    >
                        <span class="rounded-full border border-border bg-background px-3 py-1 text-xs font-medium tracking-widest text-muted-foreground uppercase">
                            {{ trans('The problem') }}
                        </span>
                        <h2
                            class="text-3xl font-semibold tracking-tight md:text-4xl"
                        >
                            {{ trans('An agent is only as good as its context') }}
                        </h2>
                        <p class="max-w-2xl text-muted-foreground">
                            {{
                                trans(
                                    'Smart models fail when they cannot see what your team knows.',
                                )
                            }}
                        </p>
                    </div>
                    <div class="grid gap-6 md:grid-cols-3">
                        <div
                            v-for="(problem, index) in problems"
                            :key="problem.title"
                            v-reveal="index * 100"
                            class="group flex flex-col gap-3 rounded-2xl border border-border bg-card p-6 transition-all duration-300 hover:-translate-y-1 hover:border-rose-500/40 hover:shadow-xl hover:shadow-rose-500/10"
                        >
                            <div
                                class="flex size-10 items-center justify-center rounded-xl bg-rose-500/10 text-rose-500 transition-transform duration-300 group-hover:scale-110"
                            >
                                <component :is="problem.icon" class="size-5" />
                            </div>
                            <h3 class="font-semibold">{{ problem.title }}</h3>
                            <p class="text-sm text-muted-foreground">
                                {{ problem.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section
                id="how-it-works"
                class="scroll-mt-16 border-t border-border"
            >
                <div class="mx-auto flex max-w-6xl flex-col gap-12 px-6 py-24">
                    <div
                        v-reveal
                        class="flex flex-col items-center gap-3 text-center"
                    >
                        <h2
                            class="text-3xl font-semibold tracking-tight md:text-4xl"
                        >
                            {{ trans('From scattered to connected in 3 steps') }}
                        </h2>
                    </div>
                    <div class="relative grid gap-6 md:grid-cols-3">
                        <div
                            class="pointer-events-none absolute top-[3.25rem] right-[16%] left-[16%] hidden h-px bg-gradient-to-r from-violet-500/0 via-sky-500/50 to-emerald-500/0 md:block"
                        />
                        <div
                            v-for="(step, index) in steps"
                            :key="step.title"
                            v-reveal="index * 120"
                            class="group relative flex flex-col gap-3 rounded-2xl border border-border bg-card p-6 transition-all duration-300 hover:-translate-y-1 hover:border-sky-500/40 hover:shadow-xl hover:shadow-sky-500/10"
                        >
                            <span
                                class="landing-gradient-text absolute top-4 right-5 text-5xl font-semibold opacity-30"
                            >
                                {{ index + 1 }}
                            </span>
                            <div
                                class="flex size-11 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 to-sky-500 text-white shadow-lg shadow-violet-500/20 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3"
                            >
                                <component :is="step.icon" class="size-5" />
                            </div>
                            <h3 class="font-semibold">{{ step.title }}</h3>
                            <p class="text-sm text-muted-foreground">
                                {{ step.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section
                id="features"
                class="scroll-mt-16 border-t border-border bg-muted/40"
            >
                <div class="mx-auto flex max-w-6xl flex-col gap-12 px-6 py-24">
                    <div
                        v-reveal
                        class="flex flex-col items-center gap-3 text-center"
                    >
                        <h2
                            class="text-3xl font-semibold tracking-tight md:text-4xl"
                        >
                            {{ trans('Built for teams that rely on AI') }}
                        </h2>
                        <p class="max-w-2xl text-muted-foreground">
                            {{
                                trans(
                                    'Everything you need to make agents reliable, private and easy to switch.',
                                )
                            }}
                        </p>
                    </div>

                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="(feature, index) in features"
                            :key="feature.title"
                            v-reveal="(index % 3) * 100"
                            class="group relative flex flex-col gap-3 overflow-hidden rounded-2xl border border-border bg-card p-6 transition-all duration-300 hover:-translate-y-1 hover:border-foreground/20 hover:shadow-xl hover:shadow-black/5"
                        >
                            <div
                                :class="[
                                    'pointer-events-none absolute -top-12 -right-12 size-32 rounded-full bg-gradient-to-br opacity-0 blur-2xl transition-opacity duration-500 group-hover:opacity-30',
                                    featureTones[index % featureTones.length],
                                ]"
                            />
                            <div
                                :class="[
                                    'relative flex size-11 items-center justify-center rounded-xl bg-gradient-to-br text-white shadow-lg transition-transform duration-300 group-hover:scale-110',
                                    featureTones[index % featureTones.length],
                                ]"
                            >
                                <component :is="feature.icon" class="size-5" />
                            </div>
                            <h3 class="font-semibold">{{ feature.title }}</h3>
                            <p class="text-sm text-muted-foreground">
                                {{ feature.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section id="free" class="scroll-mt-16 border-t border-border">
                <div class="mx-auto max-w-6xl px-6 py-24">
                    <div
                        v-reveal
                        class="relative grid items-center gap-10 overflow-hidden rounded-3xl border border-border bg-card p-10 md:grid-cols-2 md:p-14"
                    >
                        <div
                            class="absolute -top-24 -right-24 size-72 rounded-full bg-gradient-to-br from-violet-500/25 via-sky-500/20 to-emerald-500/10 blur-3xl"
                        />
                        <div class="relative flex flex-col gap-4">
                            <Badge class="w-fit gap-1.5">
                                <Gift class="size-3.5" />
                                {{ trans('Free') }}
                            </Badge>
                            <h2
                                class="text-3xl font-semibold tracking-tight md:text-4xl"
                            >
                                {{ trans('100% free. Forever open.') }}
                            </h2>
                            <p class="text-muted-foreground">
                                {{
                                    trans(
                                        'No plans, no paywalls, no surprises. Context should be a right, not a premium feature.',
                                    )
                                }}
                            </p>
                            <Button
                                size="lg"
                                class="group mt-2 w-fit transition-all hover:-translate-y-0.5"
                                as-child
                            >
                                <Link
                                    :href="
                                        isAuthenticated
                                            ? dashboard()
                                            : register()
                                    "
                                >
                                    {{
                                        isAuthenticated
                                            ? trans('Go to dashboard')
                                            : trans('Create my free account')
                                    }}
                                    <ArrowRight
                                        class="transition-transform group-hover:translate-x-1"
                                    />
                                </Link>
                            </Button>
                        </div>
                        <ul class="relative flex flex-col gap-3">
                            <li
                                v-for="(benefit, index) in freeBenefits"
                                :key="benefit"
                                v-reveal="index * 100"
                                class="flex items-center gap-3 rounded-lg border border-border bg-background px-4 py-3"
                            >
                                <Check class="size-4 text-green-500" />
                                {{ benefit }}
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <section
                id="faq"
                class="scroll-mt-16 border-t border-border bg-muted/40"
            >
                <div class="mx-auto flex max-w-3xl flex-col gap-12 px-6 py-24">
                    <h2
                        v-reveal
                        class="text-center text-3xl font-semibold tracking-tight md:text-4xl"
                    >
                        {{ trans('Frequently asked questions') }}
                    </h2>

                    <div
                        v-reveal="100"
                        class="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card"
                    >
                        <details
                            v-for="question in frequentlyAskedQuestions"
                            :key="question.title"
                            class="group p-6 transition-colors open:bg-muted/40 hover:bg-muted/40"
                        >
                            <summary
                                class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium"
                            >
                                {{ question.title }}
                                <ChevronDown
                                    class="size-4 shrink-0 transition-transform group-open:rotate-180"
                                />
                            </summary>
                            <p class="mt-3 text-sm text-muted-foreground">
                                {{ question.description }}
                            </p>
                        </details>
                    </div>
                </div>
            </section>

            <section class="border-t border-border">
                <div class="mx-auto max-w-6xl px-6 py-24">
                    <div
                        v-reveal
                        class="relative flex flex-col items-center gap-6 overflow-hidden rounded-3xl border border-border bg-muted/40 px-6 py-16 text-center"
                    >
                        <div
                            class="landing-grid-background absolute inset-0 -z-10 opacity-50"
                        />
                        <div
                            class="absolute -bottom-24 left-1/2 -z-10 h-48 w-96 -translate-x-1/2 rounded-full bg-gradient-to-r from-violet-500/25 via-sky-500/25 to-emerald-500/15 blur-3xl"
                        />
                        <h2
                            class="max-w-2xl text-3xl font-semibold tracking-tight text-balance md:text-4xl"
                        >
                            {{ trans('Stop repeating yourself to your AI.') }}
                        </h2>
                        <p class="max-w-xl text-muted-foreground">
                            {{
                                trans(
                                    'Create your free account in less than a minute.',
                                )
                            }}
                        </p>
                        <Button
                            size="lg"
                            class="group transition-all hover:-translate-y-0.5"
                            as-child
                        >
                            <Link
                                :href="
                                    isAuthenticated ? dashboard() : register()
                                "
                            >
                                {{
                                    isAuthenticated
                                        ? trans('Go to dashboard')
                                        : trans('Create my free account')
                                }}
                                <ArrowRight
                                    class="transition-transform group-hover:translate-x-1"
                                />
                            </Link>
                        </Button>
                    </div>
                </div>
            </section>
        </main>

        <footer class="relative overflow-hidden border-t border-border">
            <div
                class="absolute -bottom-32 left-1/2 -z-10 h-64 w-[40rem] -translate-x-1/2 rounded-full bg-gradient-to-r from-violet-500/10 via-sky-500/10 to-emerald-500/5 blur-3xl"
            />
            <div class="mx-auto flex max-w-6xl flex-col gap-10 px-6 pt-14 pb-8">
                <div class="grid gap-10 md:grid-cols-[1.5fr_1fr_1fr]">
                    <div class="flex flex-col gap-4">
                        <Link
                            :href="home()"
                            class="flex w-fit items-center gap-2 font-semibold"
                        >
                            <AppLogoIcon class="size-7 fill-current" />
                            {{ appName }}
                        </Link>
                        <p class="max-w-xs text-sm text-muted-foreground">
                            {{
                                trans(
                                    'The shared memory for your AI agents. Free and open source.',
                                )
                            }}
                        </p>
                    </div>

                    <nav class="flex flex-col gap-3 text-sm">
                        <a
                            v-for="navigationLink in navigationLinks"
                            :key="navigationLink.href"
                            :href="navigationLink.href"
                            class="w-fit text-muted-foreground transition-colors hover:text-foreground"
                        >
                            {{ navigationLink.label }}
                        </a>
                    </nav>

                    <nav class="flex flex-col gap-3 text-sm">
                        <Link
                            v-if="isAuthenticated"
                            :href="dashboard()"
                            class="w-fit text-muted-foreground transition-colors hover:text-foreground"
                        >
                            {{ trans('Dashboard') }}
                        </Link>
                        <template v-else>
                            <Link
                                :href="login()"
                                class="w-fit text-muted-foreground transition-colors hover:text-foreground"
                            >
                                {{ trans('Log in') }}
                            </Link>
                            <Link
                                :href="register()"
                                class="w-fit text-muted-foreground transition-colors hover:text-foreground"
                            >
                                {{ trans('Get started') }}
                            </Link>
                        </template>
                    </nav>
                </div>

                <div
                    class="flex flex-col items-center justify-between gap-4 border-t border-border pt-6 text-sm text-muted-foreground sm:flex-row"
                >
                    <p>
                        © {{ currentYear }} {{ appName }}.
                        {{ trans('All rights reserved.') }}
                    </p>
                    <LocaleSwitcher />
                </div>
            </div>
        </footer>
    </div>
</template>
