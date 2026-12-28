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

const stepTones = ['bg-[#d6adf2]', 'bg-[#5fc788]', 'bg-[#ff9412]', 'bg-[#74b9ff]', 'bg-[#ff6069]', 'bg-[#6f7de8]'];

const featureGlows = ['bg-[#d6adf2]', 'bg-[#5fc788]', 'bg-[#ff9412]', 'bg-[#74b9ff]', 'bg-[#ff6069]', 'bg-[#6f7de8]'];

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
    <Head :title="trans('Welcome')">
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link
            href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
            rel="stylesheet"
        />
    </Head>

    <div
        class="dark min-h-screen bg-[#1a1a1a] font-['Inter',ui-sans-serif,system-ui,sans-serif] text-white antialiased"
    >
        <header
            class="sticky top-3 z-50 mx-auto mt-3 flex h-14 w-[min(96%,76rem)] items-center justify-between gap-4 rounded-full border border-white/10 bg-[#262628]/90 pr-2 pl-4 shadow-lg shadow-black/20 backdrop-blur-xl"
        >
            <Link :href="home()" class="flex items-center gap-2 font-semibold">
                <span
                    class="flex size-7 items-center justify-center rounded-lg bg-[#d6adf2] text-[#1a1a1a]"
                >
                    <AppLogoIcon class="size-4 fill-current" />
                </span>
                {{ appName }}
            </Link>

            <nav
                class="hidden items-center gap-1 rounded-full border border-white/10 bg-white/5 p-1 text-sm md:flex"
            >
                <a
                    v-for="navigationLink in navigationLinks"
                    :key="navigationLink.href"
                    :href="navigationLink.href"
                    class="rounded-full px-4 py-1.5 text-[#96969b] transition-colors hover:bg-white/10 hover:text-white"
                >
                    {{ navigationLink.label }}
                </a>
            </nav>

            <div class="flex items-center gap-2">
                <LocaleSwitcher />
                <Link
                    v-if="isAuthenticated"
                    :href="dashboard()"
                    class="rounded-full bg-[#f4f4f5] px-4 py-2 text-sm font-medium text-[#1a1a1a] transition-transform hover:scale-[1.03]"
                >
                    {{ trans('Dashboard') }}
                </Link>
                <template v-else>
                    <Link
                        :href="login()"
                        class="hidden rounded-full border border-white/15 bg-white/5 px-4 py-2 text-sm transition-colors hover:bg-white/10 sm:block"
                    >
                        {{ trans('Log in') }}
                    </Link>
                    <Link
                        :href="register()"
                        class="rounded-full bg-[#f4f4f5] px-4 py-2 text-sm font-medium text-[#1a1a1a] transition-transform hover:scale-[1.03]"
                    >
                        {{ trans('Get started') }}
                    </Link>
                </template>
            </div>
        </header>

        <main>
            <section class="relative overflow-hidden">
                <div
                    class="landing-float pointer-events-none absolute -top-24 -right-40 -z-0 h-[42rem] w-[42rem] rounded-full opacity-70 blur-3xl"
                    style="
                        background:
                            radial-gradient(circle at 40% 60%, #ffffff 0%, transparent 38%),
                            radial-gradient(circle at 60% 50%, #ff1e5e 0%, transparent 55%),
                            radial-gradient(circle at 30% 30%, #d6adf2 0%, transparent 60%);
                    "
                />
                <div
                    class="pointer-events-none absolute -bottom-40 -left-40 h-[30rem] w-[30rem] rounded-full opacity-40 blur-3xl"
                    style="background: radial-gradient(circle, #007cf7 0%, transparent 65%)"
                />

                <div
                    class="relative mx-auto flex max-w-6xl flex-col items-center gap-8 px-6 pt-16 pb-12 text-center md:pt-24"
                >
                    <div
                        class="landing-hero-item flex items-center gap-3 rounded-full border border-white/15 bg-white/5 p-1 pr-4 text-xs backdrop-blur"
                    >
                        <span
                            class="rounded-full bg-[#f4f4f5] px-2.5 py-1 font-mono text-[10px] font-bold tracking-wider text-[#1a1a1a] uppercase"
                        >
                            {{ trans('Free') }}
                        </span>
                        <span class="text-[#96969b]">
                            {{ trans('Free and open source') }}
                        </span>
                    </div>

                    <h1
                        class="landing-hero-item max-w-5xl text-5xl leading-[1.02] font-medium tracking-[-0.045em] text-balance md:text-7xl lg:text-[5.5rem]"
                        style="--landing-delay: 100ms"
                    >
                        {{ trans('Give every AI agent the') }}
                        <span
                            class="mx-1 inline-flex size-[0.85em] translate-y-[0.12em] items-center justify-center rounded-[22%] bg-[#d6adf2] align-baseline text-[#1a1a1a]"
                        >
                            <AppLogoIcon class="size-[55%] fill-current" />
                        </span>
                        {{ trans('context it needs') }}
                    </h1>

                    <p
                        class="landing-hero-item max-w-2xl text-lg leading-relaxed text-balance text-white/75 md:text-xl"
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
                        <Link
                            :href="isAuthenticated ? dashboard() : register()"
                            class="group inline-flex items-center justify-center gap-2 rounded-full bg-[#f4f4f5] px-7 py-3.5 font-medium text-[#1a1a1a] transition-transform hover:scale-[1.03]"
                        >
                            {{
                                isAuthenticated
                                    ? trans('Go to dashboard')
                                    : trans('Start for free')
                            }}
                            <ArrowRight
                                class="size-4 transition-transform group-hover:translate-x-1"
                            />
                        </Link>
                        <a
                            href="#how-it-works"
                            class="inline-flex items-center justify-center rounded-full border border-white/15 bg-white/5 px-7 py-3.5 font-medium backdrop-blur transition-colors hover:bg-white/10"
                        >
                            {{ trans('See how it works') }}
                        </a>
                    </div>

                    <p
                        class="landing-hero-item font-mono text-xs tracking-wide text-[#96969b]"
                        style="--landing-delay: 380ms"
                    >
                        {{ trans('No credit card. No limits. No plans.') }}
                    </p>
                </div>

                <div
                    class="landing-hero-item relative mx-auto w-full max-w-6xl px-6 pb-20"
                    style="--landing-delay: 450ms"
                >
                    <div
                        class="overflow-hidden rounded-3xl border border-white/10 bg-[#141414] shadow-2xl shadow-black/50"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-white/10 bg-[#212121] px-4 py-3"
                        >
                            <span class="size-3 rounded-full bg-[#ff5f57]" />
                            <span class="size-3 rounded-full bg-[#febc2e]" />
                            <span class="size-3 rounded-full bg-[#28c840]" />
                            <span
                                class="mx-auto rounded-full bg-white/5 px-4 py-1 font-mono text-xs text-[#96969b]"
                            >
                                {{ appName }}
                            </span>
                        </div>

                        <div
                            class="grid items-center gap-8 p-6 text-left md:grid-cols-[1fr_auto_1fr] md:p-10"
                        >
                            <ul class="flex flex-col gap-2.5 text-sm">
                                <li
                                    v-for="(source, index) in sources"
                                    :key="source.title"
                                    :class="[
                                        'flex items-center gap-3 rounded-2xl border px-4 py-3 transition-all duration-500',
                                        index === activeSource
                                            ? 'border-[#d6adf2]/60 bg-[#d6adf2]/10 shadow-lg shadow-[#d6adf2]/10'
                                            : 'border-white/10 bg-[#212121] opacity-70',
                                    ]"
                                >
                                    <component
                                        :is="source.icon"
                                        class="size-4 shrink-0"
                                    />
                                    <span class="flex-1">{{ source.title }}</span>
                                    <Check
                                        v-if="index === activeSource"
                                        class="size-4 text-[#5fc788]"
                                    />
                                </li>
                            </ul>

                            <div
                                class="flex items-center justify-center gap-3 md:flex-col"
                            >
                                <div
                                    class="relative hidden h-12 w-px overflow-hidden bg-white/10 md:block"
                                >
                                    <span
                                        class="landing-flow absolute inset-x-0 top-0 h-1/3 bg-gradient-to-b from-transparent to-[#d6adf2]"
                                    />
                                </div>
                                <div
                                    class="landing-glow flex size-20 items-center justify-center rounded-[1.6rem] bg-[#d6adf2] text-[#1a1a1a] shadow-xl"
                                >
                                    <AppLogoIcon class="size-10 fill-current" />
                                </div>
                                <div
                                    class="relative hidden h-12 w-px overflow-hidden bg-white/10 md:block"
                                >
                                    <span
                                        class="landing-flow absolute inset-x-0 top-0 h-1/3 bg-gradient-to-b from-transparent to-[#5fc788]"
                                        style="animation-delay: 0.6s"
                                    />
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 text-sm">
                                <div
                                    class="rounded-2xl border border-white/10 bg-[#212121] p-4"
                                >
                                    <p
                                        class="mb-2 font-mono text-xs tracking-wide text-[#96969b] uppercase"
                                    >
                                        {{ agents[answeredCount % 3] }}
                                    </p>
                                    <p class="text-base">
                                        {{ trans('Answered using your real context') }}
                                        <span
                                            class="landing-caret ml-0.5 inline-block h-4 w-0.5 translate-y-0.5 bg-white"
                                        />
                                    </p>
                                </div>
                                <p
                                    class="flex items-center gap-2 font-mono text-xs text-[#96969b]"
                                >
                                    <Check class="size-3.5 text-[#5fc788]" />
                                    {{
                                        trans('Source: :name', {
                                            name: sources[activeSource].title,
                                        })
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden border-y border-white/10 py-8">
                <p
                    class="mb-6 text-center font-mono text-xs tracking-widest text-[#96969b] uppercase"
                >
                    {{ trans('Works with the agents you already use') }}
                </p>
                <div
                    class="relative [mask-image:linear-gradient(to_right,transparent,#000_15%,#000_85%,transparent)]"
                >
                    <div class="landing-marquee flex w-max gap-3">
                        <span
                            v-for="(agent, index) in marqueeAgents"
                            :key="`${agent}-${index}`"
                            class="flex items-center gap-2 rounded-full border border-white/10 bg-[#212121] px-5 py-2.5 text-base font-medium"
                        >
                            <Bot class="size-4 text-[#d6adf2]" />
                            {{ agent }}
                        </span>
                    </div>
                </div>
            </section>

            <section class="mx-auto max-w-6xl px-6 py-28">
                <div v-reveal class="mb-14 flex flex-col gap-4">
                    <span
                        class="w-fit rounded-full border border-white/15 px-3 py-1 font-mono text-[11px] tracking-widest text-[#96969b] uppercase"
                    >
                        {{ trans('The problem') }}
                    </span>
                    <h2
                        class="max-w-3xl text-4xl font-medium tracking-[-0.04em] text-balance md:text-6xl"
                    >
                        {{ trans('An agent is only as good as its context') }}
                    </h2>
                    <p class="max-w-2xl text-lg text-[#96969b]">
                        {{
                            trans(
                                'Smart models fail when they cannot see what your team knows.',
                            )
                        }}
                    </p>
                </div>
                <div class="grid gap-4 md:grid-cols-3">
                    <div
                        v-for="(problem, index) in problems"
                        :key="problem.title"
                        v-reveal="index * 100"
                        class="group flex flex-col gap-4 rounded-3xl border border-white/10 bg-[#212121] p-8 transition-all duration-300 hover:-translate-y-1 hover:border-[#ff1e5e]/40"
                    >
                        <div
                            class="flex size-11 items-center justify-center rounded-2xl bg-[#ff1e5e]/15 text-[#ff6069] transition-transform duration-300 group-hover:scale-110"
                        >
                            <component :is="problem.icon" class="size-5" />
                        </div>
                        <h3 class="text-xl font-medium tracking-tight">
                            {{ problem.title }}
                        </h3>
                        <p class="text-[#96969b]">{{ problem.description }}</p>
                    </div>
                </div>
            </section>

            <section
                id="how-it-works"
                class="mx-auto max-w-6xl scroll-mt-24 px-6 pb-28"
            >
                <div class="grid gap-12 md:grid-cols-[1fr_1.2fr]">
                    <div class="flex flex-col gap-6 md:sticky md:top-28 md:self-start">
                        <h2
                            class="text-4xl font-medium tracking-[-0.04em] text-balance md:text-6xl"
                        >
                            {{ trans('From scattered to connected in 3 steps') }}
                        </h2>
                        <ol class="flex flex-col gap-3 border-l border-white/10 pl-5">
                            <li
                                v-for="(step, index) in steps"
                                :key="step.title"
                                class="flex gap-4 text-[#96969b]"
                            >
                                <span class="font-mono text-xs leading-6 text-white">
                                    0{{ index + 1 }}
                                </span>
                                {{ step.title }}
                            </li>
                        </ol>
                    </div>

                    <div class="flex flex-col gap-4">
                        <div
                            v-for="(step, index) in steps"
                            :key="step.title"
                            v-reveal="index * 100"
                            :class="[
                                'relative flex min-h-[22rem] flex-col justify-between overflow-hidden rounded-3xl p-8 text-[#1a1a1a] md:sticky',
                                stepTones[index % stepTones.length],
                            ]"
                            :style="{ top: `${7 + index * 1.5}rem` }"
                        >
                            <div class="flex items-center justify-between">
                                <span
                                    class="rounded-full bg-black/10 px-3 py-1 font-mono text-[11px] font-bold tracking-wider uppercase"
                                >
                                    {{ trans('How it works') }}
                                </span>
                                <span class="font-mono text-sm font-bold">
                                    0{{ index + 1 }} / 0{{ steps.length }}
                                </span>
                            </div>
                            <component
                                :is="step.icon"
                                class="absolute top-16 right-8 size-28 opacity-25"
                                stroke-width="1"
                            />
                            <div class="flex flex-col gap-3">
                                <h3
                                    class="text-4xl font-medium tracking-[-0.04em] md:text-5xl"
                                >
                                    {{ step.title }}
                                </h3>
                                <p class="max-w-sm text-lg text-black/60">
                                    {{ step.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section
                id="features"
                class="mx-auto max-w-6xl scroll-mt-24 px-6 pb-28"
            >
                <div v-reveal class="mb-14 flex flex-col gap-4">
                    <h2
                        class="max-w-3xl text-4xl font-medium tracking-[-0.04em] text-balance md:text-6xl"
                    >
                        {{ trans('Built for teams that rely on AI') }}
                    </h2>
                    <p class="max-w-2xl text-lg text-[#96969b]">
                        {{
                            trans(
                                'Everything you need to make agents reliable, private and easy to switch.',
                            )
                        }}
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="(feature, index) in features"
                        :key="feature.title"
                        v-reveal="(index % 3) * 100"
                        class="group relative flex flex-col gap-4 overflow-hidden rounded-3xl border border-white/10 bg-[#212121] p-8 transition-all duration-300 hover:-translate-y-1 hover:border-white/25"
                    >
                        <div
                            :class="[
                                'pointer-events-none absolute -top-16 -right-16 size-44 rounded-full opacity-0 blur-3xl transition-opacity duration-500 group-hover:opacity-40',
                                featureGlows[index % featureGlows.length],
                            ]"
                        />
                        <div
                            :class="[
                                'relative flex size-12 items-center justify-center rounded-2xl text-[#1a1a1a] transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-3',
                                stepTones[index % stepTones.length],
                            ]"
                        >
                            <component :is="feature.icon" class="size-5" />
                        </div>
                        <h3 class="relative text-xl font-medium tracking-tight">
                            {{ feature.title }}
                        </h3>
                        <p class="relative text-[#96969b]">
                            {{ feature.description }}
                        </p>
                    </div>
                </div>
            </section>

            <section id="free" class="mx-auto max-w-6xl scroll-mt-24 px-6 pb-28">
                <div
                    v-reveal
                    class="relative overflow-hidden rounded-[2.5rem] border border-white/10 bg-[#212121] px-8 py-16 text-center md:px-16"
                >
                    <div
                        class="pointer-events-none absolute -bottom-40 left-1/2 h-80 w-[40rem] -translate-x-1/2 rounded-full opacity-40 blur-3xl"
                        style="
                            background: radial-gradient(
                                circle,
                                #d6adf2 0%,
                                transparent 65%
                            );
                        "
                    />
                    <h2
                        class="relative font-mono text-sm tracking-widest text-[#96969b] uppercase"
                    >
                        {{ trans('Free') }}
                    </h2>
                    <p
                        class="relative my-4 text-[8rem] leading-none font-medium tracking-[-0.06em] md:text-[12rem]"
                    >
                        $0
                    </p>
                    <p class="relative mx-auto max-w-xl text-lg text-white/70">
                        {{
                            trans(
                                'No plans, no paywalls, no surprises. Context should be a right, not a premium feature.',
                            )
                        }}
                    </p>
                    <ul
                        class="relative mx-auto mt-10 flex max-w-3xl flex-wrap justify-center gap-3"
                    >
                        <li
                            v-for="benefit in freeBenefits"
                            :key="benefit"
                            class="flex items-center gap-2 rounded-full border border-white/10 bg-[#1a1a1a] px-5 py-2.5 text-sm"
                        >
                            <Check class="size-4 text-[#5fc788]" />
                            {{ benefit }}
                        </li>
                    </ul>
                    <Link
                        :href="isAuthenticated ? dashboard() : register()"
                        class="group relative mt-10 inline-flex items-center gap-2 rounded-full bg-[#f4f4f5] px-7 py-3.5 font-medium text-[#1a1a1a] transition-transform hover:scale-[1.03]"
                    >
                        {{
                            isAuthenticated
                                ? trans('Go to dashboard')
                                : trans('Create my free account')
                        }}
                        <ArrowRight
                            class="size-4 transition-transform group-hover:translate-x-1"
                        />
                    </Link>
                </div>
            </section>

            <section id="faq" class="mx-auto max-w-3xl scroll-mt-24 px-6 pb-28">
                <h2
                    v-reveal
                    class="mb-10 text-4xl font-medium tracking-[-0.04em] md:text-6xl"
                >
                    {{ trans('Frequently asked questions') }}
                </h2>
                <div class="flex flex-col gap-3">
                    <details
                        v-for="question in frequentlyAskedQuestions"
                        :key="question.title"
                        v-reveal="100"
                        class="group rounded-3xl border border-white/10 bg-[#212121] px-7 py-5 transition-colors open:bg-[#242424] hover:border-white/20"
                    >
                        <summary
                            class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-medium"
                        >
                            {{ question.title }}
                            <ChevronDown
                                class="size-5 shrink-0 text-[#96969b] transition-transform group-open:rotate-180"
                            />
                        </summary>
                        <p class="mt-3 text-[#96969b]">
                            {{ question.description }}
                        </p>
                    </details>
                </div>
            </section>

            <section class="mx-auto max-w-6xl px-6 pb-24">
                <div
                    v-reveal
                    class="relative flex flex-col items-center gap-6 overflow-hidden rounded-[2.5rem] bg-[#d6adf2] px-6 py-20 text-center text-[#1a1a1a]"
                >
                    <div
                        class="landing-grid-background absolute inset-0 opacity-40 invert"
                    />
                    <h2
                        class="relative max-w-3xl text-4xl font-medium tracking-[-0.04em] text-balance md:text-6xl"
                    >
                        {{ trans('Stop repeating yourself to your AI.') }}
                    </h2>
                    <p class="relative max-w-xl text-lg text-black/60">
                        {{
                            trans(
                                'Create your free account in less than a minute.',
                            )
                        }}
                    </p>
                    <Link
                        :href="isAuthenticated ? dashboard() : register()"
                        class="group relative inline-flex items-center gap-2 rounded-full bg-[#1a1a1a] px-7 py-3.5 font-medium text-white transition-transform hover:scale-[1.03]"
                    >
                        {{
                            isAuthenticated
                                ? trans('Go to dashboard')
                                : trans('Create my free account')
                        }}
                        <ArrowRight
                            class="size-4 transition-transform group-hover:translate-x-1"
                        />
                    </Link>
                </div>
            </section>
        </main>

        <footer class="border-t border-white/10">
            <div class="mx-auto flex max-w-6xl flex-col gap-10 px-6 pt-14 pb-8">
                <div class="grid gap-10 md:grid-cols-[1.5fr_1fr_1fr]">
                    <div class="flex flex-col gap-4">
                        <Link
                            :href="home()"
                            class="flex w-fit items-center gap-2 font-semibold"
                        >
                            <span
                                class="flex size-7 items-center justify-center rounded-lg bg-[#d6adf2] text-[#1a1a1a]"
                            >
                                <AppLogoIcon class="size-4 fill-current" />
                            </span>
                            {{ appName }}
                        </Link>
                        <p class="max-w-xs text-sm text-[#96969b]">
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
                            class="w-fit text-[#96969b] transition-colors hover:text-white"
                        >
                            {{ navigationLink.label }}
                        </a>
                    </nav>

                    <nav class="flex flex-col gap-3 text-sm">
                        <Link
                            v-if="isAuthenticated"
                            :href="dashboard()"
                            class="w-fit text-[#96969b] transition-colors hover:text-white"
                        >
                            {{ trans('Dashboard') }}
                        </Link>
                        <template v-else>
                            <Link
                                :href="login()"
                                class="w-fit text-[#96969b] transition-colors hover:text-white"
                            >
                                {{ trans('Log in') }}
                            </Link>
                            <Link
                                :href="register()"
                                class="w-fit text-[#96969b] transition-colors hover:text-white"
                            >
                                {{ trans('Get started') }}
                            </Link>
                        </template>
                    </nav>
                </div>

                <div
                    class="flex flex-col items-center justify-between gap-4 border-t border-white/10 pt-6 text-sm text-[#96969b] sm:flex-row"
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
