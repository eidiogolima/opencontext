<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';

const props = defineProps<{
    html: string;
    placeholder?: string;
}>();

const emit = defineEmits<{
    input: [html: string];
}>();

const el = ref<HTMLElement | null>(null);

onMounted(() => {
    if (el.value) {
        el.value.innerHTML = props.html;
    }
});

watch(
    () => props.html,
    (html) => {
        if (el.value && el.value.innerHTML !== html) {
            el.value.innerHTML = html;
        }
    },
);

function onInput() {
    if (!el.value) {
        return;
    }

    if (el.value.innerHTML === '<br>') {
        el.value.innerHTML = '';
    }

    emit('input', el.value.innerHTML);
}

function onPaste(event: ClipboardEvent) {
    event.preventDefault();
    const text = event.clipboardData?.getData('text/plain') ?? '';
    document.execCommand('insertText', false, text);
}

defineExpose({ el });
</script>

<template>
    <div
        ref="el"
        contenteditable="true"
        spellcheck="true"
        class="editable-block min-h-[1.5em] w-full whitespace-pre-wrap break-words outline-none"
        :data-placeholder="placeholder"
        @input="onInput"
        @paste="onPaste"
    />
</template>

<style scoped>
.editable-block:empty::before {
    content: attr(data-placeholder);
    color: var(--muted-foreground);
    opacity: 0.6;
    pointer-events: none;
}

.editable-block :deep(code) {
    border-radius: 0.375rem;
    background: var(--muted);
    padding: 0.1em 0.35em;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 0.9em;
}
</style>
