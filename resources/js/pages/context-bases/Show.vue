<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Library } from '@lucide/vue';
import ContextBaseController from '@/actions/App/Http/Controllers/ContextBases/ContextBaseController';
import ContextBaseFields from '@/components/context-bases/ContextBaseFields.vue';
import Heading from '@/components/Heading.vue';
import PageContainer from '@/components/PageContainer.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
import { contextBaseColorHex } from '@/lib/contextBaseColors';
import { trans } from '@/lib/translation';
import { index } from '@/routes/context-bases';
import type { ContextBase, ContextBaseColor } from '@/types/context-base';

const props = defineProps<{
    contextBase: ContextBase;
    colors: ContextBaseColor[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Context bases', href: index() }],
    },
});
</script>

<template>
    <Head :title="props.contextBase.name" />

    <PageContainer>
        <div class="flex items-center gap-4">
            <span
                class="flex size-14 shrink-0 items-center justify-center rounded-full text-[#1a1a1a]"
                :style="{
                    backgroundColor: contextBaseColorHex[props.contextBase.color],
                }"
            >
                <Library class="size-6" />
            </span>
            <Heading
                :title="props.contextBase.name"
                :description="
                    props.contextBase.description || trans('No description')
                "
            />
        </div>

        <div
            class="rounded-[2rem] border border-dashed px-6 py-10 text-center text-sm text-muted-foreground"
        >
            {{ trans('Sources and documents will appear here soon.') }}
        </div>

        <Card v-if="props.contextBase.can_update" class="rounded-[2rem]">
            <CardHeader>
                <CardTitle>{{ trans('Base details') }}</CardTitle>
                <CardDescription>
                    {{
                        trans(
                            'Update the name, description and color of this base.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Form
                    v-bind="
                        ContextBaseController.update.form(props.contextBase.id)
                    "
                    :options="{ preserveScroll: true }"
                    class="flex max-w-xl flex-col gap-6"
                    v-slot="{ errors, processing }"
                >
                    <ContextBaseFields
                        :colors="colors"
                        :errors="errors"
                        :context-base="props.contextBase"
                        id-prefix="edit-context-base"
                    />
                    <div>
                        <Button
                            type="submit"
                            :disabled="processing"
                            data-test="update-context-base-button"
                        >
                            <Spinner v-if="processing" />
                            {{ trans('Save changes') }}
                        </Button>
                    </div>
                </Form>
            </CardContent>
        </Card>

        <Card v-if="props.contextBase.can_delete" class="rounded-[2rem]">
            <CardHeader>
                <CardTitle>{{ trans('Delete context base') }}</CardTitle>
                <CardDescription>
                    {{
                        trans(
                            'Once a context base is deleted, all of its data will be permanently deleted.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Dialog>
                    <DialogTrigger as-child>
                        <Button
                            variant="destructive"
                            data-test="delete-context-base-button"
                        >
                            {{ trans('Delete context base') }}
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <Form
                            v-bind="
                                ContextBaseController.destroy.form(
                                    props.contextBase.id,
                                )
                            "
                            class="flex flex-col gap-6"
                            v-slot="{ processing }"
                        >
                            <DialogHeader>
                                <DialogTitle>{{
                                    trans('Delete context base')
                                }}</DialogTitle>
                                <DialogDescription>
                                    {{
                                        trans(
                                            'Are you sure you want to delete :name? This action cannot be undone.',
                                            { name: props.contextBase.name },
                                        )
                                    }}
                                </DialogDescription>
                            </DialogHeader>
                            <DialogFooter class="gap-2">
                                <DialogClose as-child>
                                    <Button type="button" variant="secondary">{{
                                        trans('Cancel')
                                    }}</Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    :disabled="processing"
                                    data-test="confirm-delete-context-base-button"
                                >
                                    <Spinner v-if="processing" />
                                    {{ trans('Delete context base') }}
                                </Button>
                            </DialogFooter>
                        </Form>
                    </DialogContent>
                </Dialog>
            </CardContent>
        </Card>
    </PageContainer>
</template>
