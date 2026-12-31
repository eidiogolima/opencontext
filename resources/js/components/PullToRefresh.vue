<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { LoaderCircle, RefreshCw } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const THRESHOLD = 72;
const MAX_PULL = 110;

const pull = ref(0);
const refreshing = ref(false);
const dragging = ref(false);

let startY = 0;
let tracking = false;

const progress = computed(() => Math.min(pull.value / THRESHOLD, 1));
const offset = computed(() => (refreshing.value ? THRESHOLD * 0.7 : pull.value));
const visible = computed(() => refreshing.value || pull.value > 4);

function insideScrolledElement(target: EventTarget | null): boolean {
    let element = target instanceof Element ? target : null;

    while (element && element !== document.body) {
        if (element.scrollTop > 0) {
            return true;
        }

        element = element.parentElement;
    }

    return false;
}

function onTouchStart(event: TouchEvent) {
    if (
        refreshing.value ||
        event.touches.length !== 1 ||
        window.scrollY > 0 ||
        insideScrolledElement(event.target) ||
        document.querySelector('[role="dialog"]')
    ) {
        tracking = false;

        return;
    }

    startY = event.touches[0].clientY;
    tracking = true;
}

function onTouchMove(event: TouchEvent) {
    if (!tracking) {
        return;
    }

    const delta = event.touches[0].clientY - startY;

    if (delta <= 0) {
        pull.value = 0;
        dragging.value = false;

        return;
    }

    dragging.value = true;
    pull.value = Math.min(delta * 0.5, MAX_PULL);
}

function onTouchEnd() {
    if (!tracking) {
        return;
    }

    tracking = false;
    dragging.value = false;

    if (pull.value >= THRESHOLD) {
        refreshing.value = true;
        pull.value = THRESHOLD * 0.7;

        router.reload({
            onFinish: () => {
                refreshing.value = false;
                pull.value = 0;
            },
        });

        return;
    }

    pull.value = 0;
}

onMounted(() => {
    document.documentElement.classList.add('pull-to-refresh');
    window.addEventListener('touchstart', onTouchStart, { passive: true });
    window.addEventListener('touchmove', onTouchMove, { passive: true });
    window.addEventListener('touchend', onTouchEnd, { passive: true });
    window.addEventListener('touchcancel', onTouchEnd, { passive: true });
});

onBeforeUnmount(() => {
    document.documentElement.classList.remove('pull-to-refresh');
    window.removeEventListener('touchstart', onTouchStart);
    window.removeEventListener('touchmove', onTouchMove);
    window.removeEventListener('touchend', onTouchEnd);
    window.removeEventListener('touchcancel', onTouchEnd);
});
</script>

<template>
    <div
        v-show="visible"
        class="pointer-events-none fixed inset-x-0 top-0 z-50 flex justify-center md:hidden"
        :style="{
            transform: `translateY(calc(env(safe-area-inset-top) + ${offset - 40}px))`,
            transition: dragging ? 'none' : 'transform 200ms ease-out',
            opacity: refreshing ? 1 : progress,
        }"
        data-test="pull-to-refresh"
        aria-hidden="true"
    >
        <div
            class="flex size-10 items-center justify-center rounded-full border bg-card text-foreground shadow-lg"
        >
            <LoaderCircle v-if="refreshing" class="size-5 animate-spin" />
            <RefreshCw
                v-else
                class="size-5"
                :style="{ transform: `rotate(${progress * 270}deg)` }"
            />
        </div>
    </div>
</template>
