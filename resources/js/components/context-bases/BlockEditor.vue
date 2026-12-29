<script setup lang="ts">
import {
    Bold,
    CheckSquare,
    Code,
    GripVertical,
    Heading1,
    Heading2,
    Heading3,
    Italic,
    List,
    ListOrdered,
    Minus,
    Plus,
    Quote,
    Strikethrough,
    Terminal,
    Trash2,
    Type,
    Underline,
    Lightbulb,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed, nextTick, ref } from 'vue';
import EditableBlock from '@/components/context-bases/EditableBlock.vue';
import { trans } from '@/lib/translation';
import type { ContextBlock, ContextBlockType } from '@/types/context-base';

const blocks = defineModel<ContextBlock[]>({ required: true });

type Command = {
    type: ContextBlockType;
    label: string;
    hint: string;
    icon: Component;
};

const commands = computed<Command[]>(() => [
    { type: 'paragraph', label: trans('Text'), hint: 'text paragraph', icon: Type },
    { type: 'h1', label: trans('Heading 1'), hint: 'h1 title', icon: Heading1 },
    { type: 'h2', label: trans('Heading 2'), hint: 'h2 subtitle', icon: Heading2 },
    { type: 'h3', label: trans('Heading 3'), hint: 'h3', icon: Heading3 },
    { type: 'bullet', label: trans('Bulleted list'), hint: 'list bullet', icon: List },
    { type: 'number', label: trans('Numbered list'), hint: 'list number', icon: ListOrdered },
    { type: 'todo', label: trans('To-do list'), hint: 'todo task check', icon: CheckSquare },
    { type: 'quote', label: trans('Quote'), hint: 'quote', icon: Quote },
    { type: 'callout', label: trans('Callout'), hint: 'callout note', icon: Lightbulb },
    { type: 'code', label: trans('Code'), hint: 'code', icon: Terminal },
    { type: 'divider', label: trans('Divider'), hint: 'divider line hr', icon: Minus },
]);

const dragId = ref<string | null>(null);
const dropTarget = ref<{ id: string; position: 'before' | 'after' } | null>(null);

function onDragStart(event: DragEvent, block: ContextBlock) {
    dragId.value = block.id;

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', block.id);
        const row = (event.currentTarget as HTMLElement).closest('[data-test="editor-block"]');

        if (row) {
            event.dataTransfer.setDragImage(row, 0, 0);
        }
    }
}

function onDragOver(event: DragEvent, block: ContextBlock) {
    if (dragId.value === null) {
        return;
    }

    event.preventDefault();

    if (event.dataTransfer) {
        event.dataTransfer.dropEffect = 'move';
    }

    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    dropTarget.value = {
        id: block.id,
        position: event.clientY < rect.top + rect.height / 2 ? 'before' : 'after',
    };
}

function endDrag() {
    dragId.value = null;
    dropTarget.value = null;
}

function onDrop() {
    if (dragId.value !== null && dropTarget.value !== null) {
        moveBlock(dragId.value, dropTarget.value.id, dropTarget.value.position);
    }

    endDrag();
}

function moveBlock(id: string, targetId: string, position: 'before' | 'after') {
    if (id === targetId) {
        return;
    }

    const from = indexOfBlock(id);

    if (from === -1) {
        return;
    }

    const [item] = blocks.value.splice(from, 1);
    const target = indexOfBlock(targetId);
    blocks.value.splice(position === 'after' ? target + 1 : target, 0, item);
}

function shift(block: ContextBlock, step: -1 | 1) {
    const target = blocks.value[indexOfBlock(block.id) + step];

    if (target) {
        moveBlock(block.id, target.id, step === 1 ? 'after' : 'before');
        focusBlock(block.id, 'end');
    }
}

const editors = new Map<string, InstanceType<typeof EditableBlock>>();
const slash = ref<{ id: string; query: string; index: number } | null>(null);

const filteredCommands = computed(() => {
    const query = slash.value?.query.toLowerCase() ?? '';

    return commands.value.filter(
        (command) =>
            query === '' ||
            command.label.toLowerCase().includes(query) ||
            command.hint.includes(query),
    );
});

function newId(): string {
    return Math.random().toString(36).slice(2, 10);
}

function setEditor(id: string, instance: unknown) {
    if (instance) {
        editors.set(id, instance as InstanceType<typeof EditableBlock>);
    } else {
        editors.delete(id);
    }
}

function elementOf(id: string): HTMLElement | null {
    return (editors.get(id)?.el as HTMLElement | null) ?? null;
}

function indexOfBlock(id: string): number {
    return blocks.value.findIndex((block) => block.id === id);
}

function plainLength(html: string): number {
    const div = document.createElement('div');
    div.innerHTML = html;

    return (div.textContent ?? '').length;
}

function placeCaret(el: HTMLElement, offset: number | 'end') {
    el.focus();
    const range = document.createRange();

    if (offset === 'end') {
        range.selectNodeContents(el);
        range.collapse(false);
    } else {
        const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
        let remaining = offset;
        let placed = false;

        while (walker.nextNode()) {
            const node = walker.currentNode as Text;

            if (remaining <= node.length) {
                range.setStart(node, remaining);
                placed = true;
                break;
            }

            remaining -= node.length;
        }

        if (!placed) {
            range.selectNodeContents(el);
            range.collapse(offset === 0);
        } else {
            range.collapse(true);
        }
    }

    const selection = window.getSelection();
    selection?.removeAllRanges();
    selection?.addRange(range);
}

async function focusBlock(id: string, offset: number | 'end' = 0) {
    await nextTick();
    const el = elementOf(id);

    if (el) {
        placeCaret(el, offset);
    }
}

function caretIsAtStart(el: HTMLElement): boolean {
    const selection = window.getSelection();

    if (!selection?.rangeCount || !selection.isCollapsed) {
        return false;
    }

    const range = selection.getRangeAt(0).cloneRange();
    range.selectNodeContents(el);
    range.setEnd(selection.anchorNode as Node, selection.anchorOffset);

    return range.toString().length === 0;
}

function caretIsAtEnd(el: HTMLElement): boolean {
    const selection = window.getSelection();

    if (!selection?.rangeCount || !selection.isCollapsed) {
        return false;
    }

    const range = selection.getRangeAt(0).cloneRange();
    range.selectNodeContents(el);
    range.setStart(selection.anchorNode as Node, selection.anchorOffset);

    return range.toString().length === 0;
}

function blank(type: ContextBlockType = 'paragraph', text = ''): ContextBlock {
    return { id: newId(), type, text, checked: false };
}

function onInput(block: ContextBlock, html: string) {
    block.text = html;

    const plain = (elementOf(block.id)?.textContent ?? '').replace(/\u00a0/g, ' ');

    if (block.type === 'paragraph') {
        const shortcuts: [RegExp, ContextBlockType][] = [
            [/^# $/, 'h1'],
            [/^## $/, 'h2'],
            [/^### $/, 'h3'],
            [/^[-*] $/, 'bullet'],
            [/^1\. $/, 'number'],
            [/^\[\] $/, 'todo'],
            [/^> $/, 'quote'],
            [/^```$/, 'code'],
        ];

        for (const [pattern, type] of shortcuts) {
            if (pattern.test(plain)) {
                block.type = type;
                block.text = '';
                slash.value = null;

                return;
            }
        }

        if (plain === '---') {
            convertToDivider(block);

            return;
        }
    }

    if (plain.startsWith('/') && !plain.includes(' ') && block.type !== 'code') {
        slash.value = { id: block.id, query: plain.slice(1), index: 0 };
    } else if (slash.value?.id === block.id) {
        slash.value = null;
    }
}

function convertToDivider(block: ContextBlock) {
    const index = indexOfBlock(block.id);
    block.type = 'divider';
    block.text = '';

    const next = blocks.value[index + 1];

    if (!next) {
        const created = blank();
        blocks.value.push(created);
        focusBlock(created.id);
    } else {
        focusBlock(next.id);
    }
}

function applyCommand(command: Command) {
    if (!slash.value) {
        return;
    }

    const block = blocks.value[indexOfBlock(slash.value.id)];
    slash.value = null;

    if (!block) {
        return;
    }

    block.text = '';
    const el = elementOf(block.id);

    if (el) {
        el.innerHTML = '';
    }

    if (command.type === 'divider') {
        convertToDivider(block);

        return;
    }

    block.type = command.type;
    focusBlock(block.id);
}

function splitAtCaret(el: HTMLElement): [string, string] {
    const selection = window.getSelection();

    if (!selection?.rangeCount) {
        return [el.innerHTML, ''];
    }

    const range = selection.getRangeAt(0);
    const tail = range.cloneRange();
    tail.selectNodeContents(el);
    tail.setStart(range.endContainer, range.endOffset);

    const holder = document.createElement('div');
    holder.appendChild(tail.extractContents());

    const clean = (html: string) => (html === '<br>' ? '' : html);

    return [clean(el.innerHTML), clean(holder.innerHTML)];
}

function onKeydown(event: KeyboardEvent, block: ContextBlock) {
    const el = elementOf(block.id);

    if (!el) {
        return;
    }

    if (slash.value?.id === block.id) {
        const count = filteredCommands.value.length;

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            slash.value.index = (slash.value.index + step + count) % Math.max(count, 1);

            return;
        }

        if (event.key === 'Enter' || event.key === 'Tab') {
            event.preventDefault();
            const command = filteredCommands.value[slash.value.index];

            if (command) {
                applyCommand(command);
            }

            return;
        }

        if (event.key === 'Escape') {
            slash.value = null;

            return;
        }
    }

    const mod = event.metaKey || event.ctrlKey;

    if (mod && event.shiftKey && event.key.toLowerCase() === 'x') {
        event.preventDefault();
        format('strikeThrough');

        return;
    }

    if (mod && event.shiftKey && (event.key === 'ArrowUp' || event.key === 'ArrowDown')) {
        event.preventDefault();
        shift(block, event.key === 'ArrowUp' ? -1 : 1);

        return;
    }

    if (event.key === 'Enter') {
        if (event.shiftKey || block.type === 'code') {
            event.preventDefault();
            document.execCommand(
                block.type === 'code' ? 'insertText' : 'insertLineBreak',
                false,
                block.type === 'code' ? '\n' : undefined,
            );

            return;
        }

        event.preventDefault();
        enter(block, el);

        return;
    }

    if (event.key === 'Backspace' && caretIsAtStart(el)) {
        event.preventDefault();
        backspace(block);

        return;
    }

    if (event.key === 'ArrowUp' && caretIsAtStart(el)) {
        const previous = blocks.value[indexOfBlock(block.id) - 1];

        if (previous) {
            event.preventDefault();
            focusBlock(previous.id, 'end');
        }

        return;
    }

    if (event.key === 'ArrowDown' && caretIsAtEnd(el)) {
        const next = blocks.value[indexOfBlock(block.id) + 1];

        if (next) {
            event.preventDefault();
            focusBlock(next.id);
        }
    }
}

function enter(block: ContextBlock, el: HTMLElement) {
    const listTypes: ContextBlockType[] = ['bullet', 'number', 'todo'];

    if (listTypes.includes(block.type) && (el.textContent ?? '') === '') {
        block.type = 'paragraph';

        return;
    }

    const [before, after] = splitAtCaret(el);
    block.text = before;
    el.innerHTML = before;

    const created = blank(listTypes.includes(block.type) ? block.type : 'paragraph', after);
    blocks.value.splice(indexOfBlock(block.id) + 1, 0, created);
    focusBlock(created.id);
}

function backspace(block: ContextBlock) {
    const index = indexOfBlock(block.id);

    if (block.type !== 'paragraph') {
        block.type = 'paragraph';

        return;
    }

    const previous = blocks.value[index - 1];

    if (!previous) {
        return;
    }

    if (previous.type === 'divider') {
        blocks.value.splice(index - 1, 1);

        return;
    }

    const offset = plainLength(previous.text);
    previous.text += block.text;
    blocks.value.splice(index, 1);
    focusBlock(previous.id, offset);
}

function addAfter(block: ContextBlock) {
    const created = blank();
    blocks.value.splice(indexOfBlock(block.id) + 1, 0, created);
    focusBlock(created.id);
}

function remove(block: ContextBlock) {
    if (blocks.value.length === 1) {
        block.type = 'paragraph';
        block.text = '';

        return;
    }

    const index = indexOfBlock(block.id);
    blocks.value.splice(index, 1);
    const target = blocks.value[Math.max(index - 1, 0)];

    if (target) {
        focusBlock(target.id, 'end');
    }
}

function format(command: 'bold' | 'italic' | 'underline' | 'strikeThrough') {
    document.execCommand(command);
}

function formatCode() {
    const selection = window.getSelection();

    if (!selection?.rangeCount || selection.isCollapsed) {
        return;
    }

    const range = selection.getRangeAt(0);
    const code = document.createElement('code');

    try {
        range.surroundContents(code);
    } catch {
        return;
    }

    const host = (code.parentElement?.closest('[contenteditable]') ?? null) as HTMLElement | null;
    host?.dispatchEvent(new Event('input', { bubbles: true }));
}

function numberFor(index: number): number {
    let count = 1;

    for (let i = index - 1; i >= 0 && blocks.value[i].type === 'number'; i--) {
        count++;
    }

    return count;
}

const placeholders: Partial<Record<ContextBlockType, string>> = {};

function placeholderFor(block: ContextBlock): string {
    if (block.type === 'h1') {
        return trans('Heading 1');
    }

    if (block.type === 'h2') {
        return trans('Heading 2');
    }

    if (block.type === 'h3') {
        return trans('Heading 3');
    }

    if (block.type === 'paragraph' && blocks.value.length === 1) {
        return trans("Write something, or type '/' for commands");
    }

    return placeholders[block.type] ?? '';
}

const textClasses: Partial<Record<ContextBlockType, string>> = {
    h1: 'text-3xl font-bold tracking-tight',
    h2: 'text-2xl font-semibold tracking-tight',
    h3: 'text-xl font-semibold',
    quote: 'border-l-4 pl-4 italic text-muted-foreground',
    code: 'rounded-xl bg-muted px-4 py-3 font-mono text-sm',
    callout: 'rounded-xl bg-muted px-4 py-3',
};
</script>

<template>
    <div class="flex flex-col gap-1" data-test="block-editor">
        <div
            class="sticky top-2 z-10 flex w-fit items-center gap-1 self-start rounded-full border bg-card/95 p-1 shadow-sm backdrop-blur"
        >
            <button
                v-for="item in [
                    { label: trans('Bold'), icon: Bold, run: () => format('bold') },
                    { label: trans('Italic'), icon: Italic, run: () => format('italic') },
                    { label: trans('Underline'), icon: Underline, run: () => format('underline') },
                    { label: trans('Strikethrough'), icon: Strikethrough, run: () => format('strikeThrough') },
                    { label: trans('Inline code'), icon: Code, run: formatCode },
                ]"
                :key="item.label"
                type="button"
                class="flex size-8 items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground"
                :title="item.label"
                :aria-label="item.label"
                @mousedown.prevent
                @click="item.run()"
            >
                <component :is="item.icon" class="size-4" />
            </button>
        </div>

        <div
            v-for="(block, index) in blocks"
            :key="block.id"
            class="group relative flex items-start gap-1"
            :class="[
                dragId === block.id ? 'opacity-40' : '',
                dropTarget?.id === block.id && dragId !== block.id
                    ? dropTarget.position === 'before'
                        ? 'shadow-[0_-2px_0_0_#d6adf2]'
                        : 'shadow-[0_2px_0_0_#d6adf2]'
                    : '',
            ]"
            data-test="editor-block"
            @dragover="onDragOver($event, block)"
            @drop.prevent="onDrop"
        >
            <div
                class="flex w-[4.5rem] shrink-0 justify-end gap-0.5 pt-1 opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100"
            >
                <button
                    type="button"
                    class="flex size-6 items-center justify-center rounded text-muted-foreground hover:bg-muted"
                    :title="trans('Add block')"
                    :aria-label="trans('Add block')"
                    @click="addAfter(block)"
                >
                    <Plus class="size-4" />
                </button>
                <button
                    type="button"
                    draggable="true"
                    class="flex size-6 cursor-grab items-center justify-center rounded text-muted-foreground hover:bg-muted active:cursor-grabbing"
                    :title="trans('Drag to move')"
                    :aria-label="trans('Drag to move')"
                    data-test="block-drag-handle"
                    @dragstart="onDragStart($event, block)"
                    @dragend="endDrag"
                >
                    <GripVertical class="size-4" />
                </button>
                <button
                    type="button"
                    class="flex size-6 items-center justify-center rounded text-muted-foreground hover:bg-muted hover:text-destructive"
                    :title="trans('Delete block')"
                    :aria-label="trans('Delete block')"
                    @click="remove(block)"
                >
                    <Trash2 class="size-4" />
                </button>
            </div>

            <div class="relative min-w-0 flex-1 py-1">
                <hr v-if="block.type === 'divider'" class="my-3 border-border" />

                <div v-else class="flex items-start gap-2">
                    <span
                        v-if="block.type === 'bullet'"
                        class="select-none pt-px text-lg leading-6"
                        >•</span
                    >
                    <span
                        v-else-if="block.type === 'number'"
                        class="min-w-5 select-none pt-px text-right text-muted-foreground"
                        >{{ numberFor(index) }}.</span
                    >
                    <input
                        v-else-if="block.type === 'todo'"
                        v-model="block.checked"
                        type="checkbox"
                        class="mt-1.5 size-4 shrink-0 accent-[#d6adf2]"
                    />

                    <EditableBlock
                        :ref="(instance) => setEditor(block.id, instance)"
                        :html="block.text"
                        :placeholder="placeholderFor(block)"
                        :class="[
                            textClasses[block.type],
                            block.type === 'todo' && block.checked
                                ? 'text-muted-foreground line-through'
                                : '',
                        ]"
                        @input="(html: string) => onInput(block, html)"
                        @keydown="(event: KeyboardEvent) => onKeydown(event, block)"
                    />
                </div>

                <div
                    v-if="slash?.id === block.id && filteredCommands.length > 0"
                    class="absolute top-full left-0 z-20 mt-1 w-64 overflow-hidden rounded-2xl border bg-popover p-1 shadow-lg"
                    data-test="slash-menu"
                >
                    <button
                        v-for="(command, commandIndex) in filteredCommands"
                        :key="command.type"
                        type="button"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm"
                        :class="
                            commandIndex === slash.index ? 'bg-muted' : 'hover:bg-muted'
                        "
                        @mousedown.prevent="applyCommand(command)"
                    >
                        <component :is="command.icon" class="size-4 text-muted-foreground" />
                        {{ command.label }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
