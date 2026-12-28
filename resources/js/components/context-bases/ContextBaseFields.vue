<script setup lang="ts">
import ColorPicker from '@/components/context-bases/ColorPicker.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { trans } from '@/lib/translation';
import type { ContextBase, ContextBaseColor } from '@/types/context-base';

defineProps<{
    colors: ContextBaseColor[];
    errors: Record<string, string>;
    contextBase?: ContextBase;
    idPrefix: string;
}>();
</script>

<template>
    <div class="grid gap-2">
        <Label :for="`${idPrefix}-name`">{{ trans('Name') }}</Label>
        <Input
            :id="`${idPrefix}-name`"
            name="name"
            required
            maxlength="255"
            :default-value="contextBase?.name"
            :placeholder="trans('e.g. Product docs')"
        />
        <InputError :message="errors.name" />
    </div>

    <div class="grid gap-2">
        <Label :for="`${idPrefix}-description`">{{
            trans('Description')
        }}</Label>
        <textarea
            :id="`${idPrefix}-description`"
            name="description"
            rows="3"
            maxlength="2000"
            :value="contextBase?.description ?? ''"
            :placeholder="trans('Optional. What kind of context lives here?')"
            class="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
        />
        <InputError :message="errors.description" />
    </div>

    <div class="grid gap-2">
        <Label>{{ trans('Color') }}</Label>
        <ColorPicker :colors="colors" :default-value="contextBase?.color" />
        <InputError :message="errors.color" />
    </div>
</template>
