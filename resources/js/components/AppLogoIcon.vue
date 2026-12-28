<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();

// Unique ids so several logos on one page never share gradients.
const uid = `oc-logo-${Math.random().toString(36).slice(2, 9)}`;
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 256 256"
        :class="className"
        v-bind="$attrs"
    >
        
        <defs><linearGradient :id="`${uid}-g1`" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f4dcff"/><stop offset="1" stop-color="#b78cff"/></linearGradient><linearGradient :id="`${uid}-g2`" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#b78cff"/><stop offset="1" stop-color="#6f8bff"/></linearGradient><linearGradient :id="`${uid}-g3`" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6f8bff"/><stop offset="1" stop-color="#4fd1c5"/></linearGradient><filter :id="`${uid}-s`" x="-20%" y="-20%" width="140%" height="140%"><feDropShadow dx="0" dy="5" stdDeviation="5" flood-color="#000" flood-opacity=".55"/></filter></defs><rect width="256" height="256" rx="64" fill="#161618"/><g fill="none" :stroke="`url(#${uid}-g1)`" stroke-width="20" stroke-linecap="round" :filter="`url(#${uid}-s)`" transform="rotate(0 128 128)"><path d="M128 32 A96 96 0 0 1 222.5 111.3" transform="rotate(0 128 128)"/>
<path d="M128 32 A96 96 0 0 1 222.5 111.3" transform="rotate(120 128 128)"/>
<path d="M128 32 A96 96 0 0 1 222.5 111.3" transform="rotate(240 128 128)"/></g><g fill="none" :stroke="`url(#${uid}-g2)`" stroke-width="20" stroke-linecap="round" :filter="`url(#${uid}-s)`" transform="rotate(40 128 128)"><path d="M128 62 A66 66 0 0 1 193.0 116.5" transform="rotate(0 128 128)"/>
<path d="M128 62 A66 66 0 0 1 193.0 116.5" transform="rotate(120 128 128)"/>
<path d="M128 62 A66 66 0 0 1 193.0 116.5" transform="rotate(240 128 128)"/></g><g fill="none" :stroke="`url(#${uid}-g3)`" stroke-width="20" stroke-linecap="round" :filter="`url(#${uid}-s)`" transform="rotate(80 128 128)"><path d="M128 92 A36 36 0 0 1 163.5 121.7" transform="rotate(0 128 128)"/>
<path d="M128 92 A36 36 0 0 1 163.5 121.7" transform="rotate(120 128 128)"/>
<path d="M128 92 A36 36 0 0 1 163.5 121.7" transform="rotate(240 128 128)"/></g><circle cx="128" cy="128" r="9" fill="#fff"/>
    </svg>
</template>
