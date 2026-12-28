<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name;
</script>

<template>
    <AppLogoIcon
        class="size-8! shrink-0 transition-transform duration-300 group-hover/menu-item:rotate-6"
    />
    <div
        class="ml-1 grid flex-1 text-left text-sm group-data-[collapsible=icon]:hidden"
    >
        <span class="mb-0.5 truncate leading-tight font-semibold tracking-tight">{{
            name
        }}</span>
    </div>
</template>
