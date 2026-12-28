<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name;
</script>

<template>
    <div
        class="flex aspect-square size-8 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 via-sky-500 to-emerald-500 text-white shadow-md shadow-violet-500/20 transition-transform duration-300 group-hover/menu-item:rotate-6"
    >
        <AppLogoIcon class="size-5 fill-current text-white" />
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold tracking-tight">{{
            name
        }}</span>
    </div>
</template>
