<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Copy, KeyRound, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { currentLanguageTag, trans } from '@/lib/translation';
import { destroy, store } from '@/routes/api-tokens';

type TokenRow = {
    id: number;
    name: string;
    last_used_at: string | null;
    created_at: string | null;
};

const props = defineProps<{
    tokens: TokenRow[];
    apiUrl: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'API tokens', href: '#' }],
    },
});

const name = ref('');
const creating = ref(false);
const failed = ref(false);
const newToken = ref<string | null>(null);
const copied = ref(false);

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

async function createToken() {
    if (name.value.trim() === '') {
        return;
    }

    creating.value = true;
    failed.value = false;

    try {
        const response = await fetch(store.url(), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            credentials: 'same-origin',
            body: JSON.stringify({ name: name.value.trim() }),
        });

        if (!response.ok) {
            throw new Error('create failed');
        }

        const data = await response.json();
        newToken.value = data.token;
        copied.value = false;
        name.value = '';
        router.reload({ only: ['tokens'] });
    } catch {
        failed.value = true;
    } finally {
        creating.value = false;
    }
}

async function copyToken() {
    if (!newToken.value) {
        return;
    }

    await navigator.clipboard.writeText(newToken.value);
    copied.value = true;
}

function revoke(token: TokenRow) {
    router.delete(destroy.url({ api_token: token.id }), {
        preserveScroll: true,
    });
}

function formatDate(value: string | null): string {
    return value
        ? new Date(value).toLocaleString(currentLanguageTag())
        : trans('Never');
}
</script>

<template>
    <Head :title="trans('API tokens')" />

    <h1 class="sr-only">{{ trans('API tokens') }}</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="trans('API tokens')"
            :description="
                trans(
                    'Let agents and apps search your context bases through the API.',
                )
            "
        />

        <form class="flex max-w-xl gap-2" @submit.prevent="createToken">
            <Input
                v-model="name"
                class="h-11 rounded-xl"
                maxlength="80"
                :placeholder="trans('Token name, e.g. My agent')"
                data-test="api-token-name"
            />
            <Button
                type="submit"
                class="h-11 rounded-full"
                :disabled="creating || name.trim() === ''"
                data-test="api-token-create"
            >
                <Spinner v-if="creating" />
                <KeyRound v-else />
                {{ trans('Create token') }}
            </Button>
        </form>

        <p v-if="failed" class="text-sm text-destructive">
            {{ trans('Could not create the token.') }}
        </p>

        <div
            v-if="newToken"
            class="max-w-xl rounded-2xl border bg-muted/40 p-4"
            data-test="api-token-new"
        >
            <p class="mb-2 text-sm">
                {{ trans('Copy your token now. It will not be shown again.') }}
            </p>
            <div class="flex items-center gap-2">
                <code class="min-w-0 flex-1 truncate rounded-lg bg-background px-3 py-2 text-xs">
                    {{ newToken }}
                </code>
                <Button variant="secondary" class="rounded-full" @click="copyToken">
                    <Copy />
                    {{ copied ? trans('Copied') : trans('Copy') }}
                </Button>
            </div>
        </div>

        <ul v-if="props.tokens.length > 0" class="max-w-xl divide-y rounded-2xl border">
            <li
                v-for="token in props.tokens"
                :key="token.id"
                class="flex items-center justify-between gap-3 px-4 py-3"
                data-test="api-token-row"
            >
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">{{ token.name }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ trans('Last used') }}: {{ formatDate(token.last_used_at) }}
                    </p>
                </div>
                <Button
                    variant="ghost"
                    size="icon"
                    class="rounded-full"
                    :aria-label="trans('Revoke')"
                    @click="revoke(token)"
                >
                    <Trash2 />
                </Button>
            </li>
        </ul>
        <p v-else class="text-sm text-muted-foreground">
            {{ trans('No tokens yet.') }}
        </p>

        <div class="max-w-xl space-y-2">
            <p class="text-sm font-medium">{{ trans('Example') }}</p>
            <pre class="overflow-x-auto rounded-2xl border bg-muted/40 p-4 text-xs">curl -X POST {{ props.apiUrl }}/search \
  -H "Authorization: Bearer oc_..." \
  -H "Content-Type: application/json" \
  -d '{"query": "your question"}'</pre>
        </div>
    </div>
</template>
