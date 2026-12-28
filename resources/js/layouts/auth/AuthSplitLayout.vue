<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { onBeforeUnmount, onMounted } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import { trans } from '@/lib/translation';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const appName = page.props.name;
const currentYear = new Date().getFullYear();

// Menus and dialogs are rendered outside this layout (in <body>), so the
// dark theme of the Home is applied to the whole document while on auth pages.
let hadDarkClass = false;

onMounted(() => {
    hadDarkClass = document.documentElement.classList.contains('dark');
    document.documentElement.classList.add('dark');
});

onBeforeUnmount(() => {
    if (!hadDarkClass) {
        document.documentElement.classList.remove('dark');
    }
});
</script>

<template>
    <div
        class="dark relative flex min-h-svh flex-col overflow-hidden bg-[#1a1a1a] font-['Inter',ui-sans-serif,system-ui,sans-serif] text-white antialiased"
    >
        <div
            class="landing-float pointer-events-none absolute -top-24 -right-40 h-[38rem] w-[38rem] rounded-full opacity-60 blur-3xl"
            style="
                background:
                    radial-gradient(circle at 40% 60%, #ffffff 0%, transparent 38%),
                    radial-gradient(circle at 60% 50%, #ff1e5e 0%, transparent 55%),
                    radial-gradient(circle at 30% 30%, #d6adf2 0%, transparent 60%);
            "
        />
        <div
            class="pointer-events-none absolute -bottom-40 -left-40 h-[28rem] w-[28rem] rounded-full opacity-40 blur-3xl"
            style="background: radial-gradient(circle, #007cf7 0%, transparent 65%)"
        />

        <header
            class="relative z-10 mx-auto mt-3 flex h-14 w-[min(96%,76rem)] items-center justify-between gap-4 rounded-full border border-white/10 bg-[#262628]/90 pr-2 pl-4 shadow-lg shadow-black/20 backdrop-blur-xl"
        >
            <Link :href="home()" class="flex items-center gap-2 font-semibold">
                <AppLogoIcon class="size-8" />
                {{ appName }}
            </Link>
            <div class="flex items-center gap-2">
                <Link
                    :href="home()"
                    class="flex items-center gap-1.5 rounded-full px-3 py-2 text-sm text-[#96969b] transition-colors hover:bg-white/10 hover:text-white"
                >
                    <ArrowLeft class="size-4" />
                    <span class="hidden sm:inline">{{
                        trans('Back to home')
                    }}</span>
                </Link>
                <LocaleSwitcher />
            </div>
        </header>

        <main
            class="relative z-10 flex flex-1 items-center justify-center px-4 py-10 md:py-16"
        >
            <div
                class="flex w-full max-w-md flex-col gap-8 rounded-3xl [&_[data-slot=button]]:rounded-full [&_[data-slot=input]]:h-11 [&_[data-slot=input]]:rounded-xl border border-white/10 bg-[#212121]/90 p-7 shadow-2xl shadow-black/50 backdrop-blur-xl md:p-10"
            >
                <div class="flex flex-col gap-3">
                    <AppLogoIcon class="size-10" />
                    <h1
                        v-if="title"
                        class="text-3xl leading-tight font-medium tracking-[-0.03em] text-balance"
                    >
                        {{ title }}
                    </h1>
                    <p
                        v-if="description"
                        class="text-sm leading-relaxed text-balance text-[#96969b]"
                    >
                        {{ description }}
                    </p>
                </div>
                <slot />
            </div>
        </main>

        <footer class="relative z-10 pb-6 text-center text-xs text-[#96969b]">
            &copy; {{ currentYear }} {{ appName }}
        </footer>
    </div>
</template>
