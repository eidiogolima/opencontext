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
    <SidebarGroup class="px-3 py-1 group-data-[collapsible=icon]:px-2">
        <SidebarGroupLabel
            class="px-4 font-mono text-[11px] font-bold tracking-wider text-sidebar-foreground/50 uppercase"
        >
            {{ trans(label) }}
        </SidebarGroupLabel>
        <SidebarMenu class="gap-1">
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="trans(item.title)"
                    class="group/nav h-11 rounded-full px-4 text-sidebar-foreground/70 transition-all duration-200 hover:text-sidebar-foreground data-[active=true]:bg-[#d6adf2] data-[active=true]:font-medium data-[active=true]:text-[#1a1a1a]"
                >
                    <Link :href="item.href">
                        <component
                            :is="item.icon"
                            class="transition-transform duration-200 group-hover/nav:scale-110"
                        />
                        <span>{{ trans(item.title) }}</span>
                    </Link>
                </SidebarMenuButton>
                <SidebarMenuBadge
                    v-if="item.badge"
                    class="rounded-full bg-[#ff6069] font-mono text-[10px] font-bold text-white"
                >
                    {{ item.badge }}
                </SidebarMenuBadge>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
