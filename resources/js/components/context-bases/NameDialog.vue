<script setup lang="ts">
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { trans } from '@/lib/translation';

const props = defineProps<{
    title: string;
    initial?: string;
    submitLabel: string;
    placeholder?: string;
}>();

const emit = defineEmits<{ submit: [name: string] }>();
const open = defineModel<boolean>('open', { default: false });
const name = ref('');

watch(open, (isOpen) => {
    if (isOpen) {
        name.value = props.initial ?? '';
    }
});

function submit() {
    const value = name.value.trim();

    if (value === '') {
        return;
    }

    emit('submit', value);
    open.value = false;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <form class="flex flex-col gap-6" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ title }}</DialogTitle>
                </DialogHeader>
                <Input
                    v-model="name"
                    maxlength="255"
                    required
                    autofocus
                    :placeholder="placeholder"
                    data-test="node-name-input"
                />
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">
                            {{ trans('Cancel') }}
                        </Button>
                    </DialogClose>
                    <Button type="submit" data-test="node-name-submit">
                        {{ submitLabel }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
