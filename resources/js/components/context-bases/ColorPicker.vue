<script setup lang="ts">
import {
    contextBaseColorHex,
    contextBaseColorLabel,
} from '@/lib/contextBaseColors';
import { trans } from '@/lib/translation';
import type { ContextBaseColor } from '@/types/context-base';

defineProps<{
    colors: ContextBaseColor[];
    defaultValue?: ContextBaseColor;
}>();
</script>

<template>
    <div class="flex flex-wrap gap-3" role="radiogroup">
        <label
            v-for="color in colors"
            :key="color"
            class="cursor-pointer"
            :title="trans(contextBaseColorLabel[color])"
        >
            <input
                type="radio"
                name="color"
                :value="color"
                :checked="color === (defaultValue ?? colors[0])"
                class="peer sr-only"
            />
            <span
                class="block size-9 rounded-full border-2 border-transparent ring-offset-2 ring-offset-card transition peer-checked:ring-2 peer-checked:ring-foreground peer-focus-visible:ring-2 peer-focus-visible:ring-ring"
                :style="{ backgroundColor: contextBaseColorHex[color] }"
            />
            <span class="sr-only">{{
                trans(contextBaseColorLabel[color])
            }}</span>
        </label>
    </div>
</template>
