<script setup lang="ts">
import { trans } from '@/lib/translation';
import { Link } from '@inertiajs/vue3';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

const { label = 'Platform' } = defineProps<{
    items: NavItem[];
    label?: string;
}>();

const { isCurrentUrl } = useCurrentUrl();
</script>

<template>
    <SidebarGroup class="px-3 py-1">
        <SidebarGroupLabel
            class="px-2 text-[11px] font-semibold tracking-wider text-sidebar-foreground/50 uppercase"
        >
            {{ trans(label) }}
        </SidebarGroupLabel>
        <SidebarMenu class="gap-1">
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <span
                    class="absolute top-1/2 -left-3 h-5 w-1 -translate-y-1/2 rounded-r-full bg-gradient-to-b from-violet-500 to-sky-500 transition-all duration-300"
                    :class="
                        isCurrentUrl(item.href)
                            ? 'scale-y-100 opacity-100'
                            : 'scale-y-0 opacity-0'
                    "
                />
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="trans(item.title)"
                    class="group/nav h-9 rounded-lg transition-all duration-200 hover:translate-x-0.5 data-[active=true]:bg-gradient-to-r data-[active=true]:from-violet-500/15 data-[active=true]:to-sky-500/5 data-[active=true]:font-medium"
                >
                    <Link :href="item.href">
                        <component
                            :is="item.icon"
                            class="transition-transform duration-200 group-hover/nav:scale-110"
                            :class="
                                isCurrentUrl(item.href)
                                    ? 'text-violet-500'
                                    : ''
                            "
                        />
                        <span>{{ trans(item.title) }}</span>
                    </Link>
                </SidebarMenuButton>
                <SidebarMenuBadge
                    v-if="item.badge"
                    class="rounded-full bg-violet-500/15 text-violet-600 dark:text-violet-300"
                >
                    {{ item.badge }}
                </SidebarMenuBadge>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
