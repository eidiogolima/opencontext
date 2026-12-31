<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import GithubLink from '@/components/GithubLink.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import NotificationBell from '@/components/notifications/NotificationBell.vue';
import TeamSwitcher from '@/components/teams/TeamSwitcher.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const appName = usePage().props.name;
</script>

<template>
    <header
        class="sticky top-3 z-30 mx-3 mt-3 flex h-14 shrink-0 items-center gap-2 rounded-full border bg-card/90 px-5 pt-[env(safe-area-inset-top)] shadow-lg shadow-black/10 backdrop-blur-xl md:mx-6 md:mt-4 md:pt-0"
    >
        <Link
            :href="dashboard()"
            class="flex shrink-0 items-center gap-2 font-semibold md:hidden"
        >
            <AppLogoIcon class="size-6 fill-current" />
            <span class="hidden min-[400px]:inline">{{ appName }}</span>
        </Link>
        <div class="hidden items-center gap-2 md:flex">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>
        <div class="ml-auto flex min-w-0 items-center gap-1 sm:gap-2">
            <TeamSwitcher />
            <div class="hidden md:block">
                <GithubLink />
            </div>
            <LocaleSwitcher />
            <div class="hidden md:block">
                <NotificationBell />
            </div>
        </div>
    </header>
</template>
