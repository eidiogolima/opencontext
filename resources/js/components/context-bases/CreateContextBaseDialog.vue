<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import ContextBaseController from '@/actions/App/Http/Controllers/ContextBases/ContextBaseController';
import ContextBaseFields from '@/components/context-bases/ContextBaseFields.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { trans } from '@/lib/translation';
import type { ContextBaseColor } from '@/types/context-base';

defineProps<{
    colors: ContextBaseColor[];
}>();

const open = ref(false);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button
                class="rounded-full"
                data-test="new-context-base-button"
            >
                <Plus />
                {{ trans('New context base') }}
            </Button>
        </DialogTrigger>
        <DialogContent>
            <Form
                v-if="open"
                v-bind="ContextBaseController.store.form()"
                class="flex flex-col gap-6"
                v-slot="{ errors, processing }"
            >
                <DialogHeader>
                    <DialogTitle>{{ trans('Create context base') }}</DialogTitle>
                    <DialogDescription>
                        {{
                            trans(
                                'Give it a name and a short description. You can create as many as you need.',
                            )
                        }}
                    </DialogDescription>
                </DialogHeader>

                <ContextBaseFields
                    :colors="colors"
                    :errors="errors"
                    id-prefix="create-context-base"
                />

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">{{
                            trans('Cancel')
                        }}</Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        :disabled="processing"
                        data-test="create-context-base-button"
                    >
                        <Spinner v-if="processing" />
                        {{ trans('Create context base') }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
