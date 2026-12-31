<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Braces, BookOpen, Check, Copy, KeyRound, Plug, ShieldCheck, Unplug } from '@lucide/vue';
import { ref } from 'vue';
import PageContainer from '@/components/PageContainer.vue';
import { Button } from '@/components/ui/button';
import { currentLanguageTag, trans } from '@/lib/translation';
import { destroy, index as apiTokensIndex } from '@/routes/api-tokens';
import { docs } from '@/routes';
import { index as integrationsIndex } from '@/routes/integrations';

type Connection = {
    id: number;
    name: string;
    last_used_at: string | null;
    created_at: string | null;
};

const props = defineProps<{
    connections: Connection[];
    mcpUrl: string;
    apiUrl: string;
    discoveryUrl: string;
    resourceUrl: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Integrations', href: integrationsIndex() }],
    },
});

const copiedKey = ref<string | null>(null);

const clients = [
    {
        key: 'claude',
        name: 'Claude Code',
        command: `claude mcp add --transport http opencontext ${props.mcpUrl}`,
    },
    {
        key: 'codex',
        name: 'Codex CLI',
        command: `codex mcp add opencontext --url ${props.mcpUrl}`,
    },
    {
        key: 'cursor',
        name: 'Cursor / Windsurf / VS Code',
        command: JSON.stringify(
            { mcpServers: { opencontext: { url: props.mcpUrl } } },
            null,
            2,
        ),
    },
];

const apiExamples = [
    {
        key: 'api-bases',
        name: 'GET /bases',
        command: `curl -H "Authorization: Bearer oc_..." ${props.apiUrl}/bases`,
    },
    {
        key: 'api-documents',
        name: 'GET /bases/{id}/documents',
        command: `curl -H "Authorization: Bearer oc_..." ${props.apiUrl}/bases/1/documents`,
    },
    {
        key: 'api-search',
        name: 'POST /search',
        command: `curl -X POST ${props.apiUrl}/search \\\n  -H "Authorization: Bearer oc_..." \\\n  -H "Content-Type: application/json" \\\n  -d '{"query": "refund policy", "base_id": 1, "limit": 8}'`,
    },
];

async function copy(key: string, text: string) {
    await navigator.clipboard.writeText(text);
    copiedKey.value = key;
    setTimeout(() => {
        if (copiedKey.value === key) {
            copiedKey.value = null;
        }
    }, 2000);
}

function disconnect(connection: Connection) {
    if (!window.confirm(trans('Disconnect this app?'))) {
        return;
    }

    router.delete(destroy.url({ api_token: connection.id }), {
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
    <Head :title="trans('Integrations')" />

    <PageContainer>
        <div>
            <h1 class="text-3xl font-semibold tracking-tight md:text-4xl">
                {{ trans('Integrations') }}
            </h1>
            <p class="mt-2 max-w-2xl text-muted-foreground">
                {{
                    trans(
                        'Connect AI agents to your context through MCP. Sign-in uses OAuth: no token to copy.',
                    )
                }}
            </p>
        </div>

        <section class="space-y-3 rounded-2xl border bg-card p-5">
            <div class="flex items-center gap-2 font-medium">
                <Plug class="size-4" />
                {{ trans('MCP server URL') }}
            </div>
            <div class="flex items-center gap-2">
                <code
                    class="flex-1 truncate rounded-xl bg-muted px-3 py-2 text-sm"
                    data-test="mcp-url"
                    >{{ mcpUrl }}</code
                >
                <Button
                    variant="outline"
                    class="rounded-full"
                    @click="copy('url', mcpUrl)"
                >
                    <Check v-if="copiedKey === 'url'" />
                    <Copy v-else />
                    {{ copiedKey === 'url' ? trans('Copied') : trans('Copy') }}
                </Button>
            </div>
        </section>

        <section class="space-y-4 rounded-2xl border bg-card p-5">
            <div class="flex items-center gap-2 font-medium">
                <ShieldCheck class="size-4" />
                {{ trans('Add an MCP client with OAuth') }}
            </div>
            <ol
                class="list-decimal space-y-1 pl-5 text-sm text-muted-foreground"
            >
                <li>{{ trans('Add the server URL to your client (below).') }}</li>
                <li>
                    {{
                        trans(
                            'The client registers itself and opens a consent screen here.',
                        )
                    }}
                </li>
                <li>
                    {{ trans('Review the access and click Allow.') }}
                </li>
                <li>
                    {{
                        trans(
                            'The app shows up in the list below, where you can disconnect it.',
                        )
                    }}
                </li>
            </ol>

            <div v-for="client in clients" :key="client.key" class="space-y-2">
                <div class="text-sm font-medium">{{ client.name }}</div>
                <div class="flex items-start gap-2">
                    <pre
                        class="flex-1 overflow-x-auto rounded-xl bg-muted px-3 py-2 text-xs"
                        >{{ client.command }}</pre
                    >
                    <Button
                        variant="outline"
                        size="sm"
                        class="rounded-full"
                        @click="copy(client.key, client.command)"
                    >
                        <Check v-if="copiedKey === client.key" />
                        <Copy v-else />
                        {{
                            copiedKey === client.key
                                ? trans('Copied')
                                : trans('Copy')
                        }}
                    </Button>
                </div>
            </div>

            <details class="text-sm text-muted-foreground">
                <summary class="cursor-pointer">
                    {{ trans('OAuth discovery URLs') }}
                </summary>
                <ul class="mt-2 space-y-1">
                    <li>
                        <code class="break-all">{{ resourceUrl }}</code>
                    </li>
                    <li>
                        <code class="break-all">{{ discoveryUrl }}</code>
                    </li>
                </ul>
            </details>
        </section>

        <section class="space-y-4 rounded-2xl border bg-card p-5">
            <div class="flex items-center gap-2 font-medium">
                <Braces class="size-4" />
                {{ trans('Integrate through the API') }}
            </div>
            <p class="text-sm text-muted-foreground">
                {{
                    trans(
                        'Use the REST API to search your context from your own code. Send a personal token in the Authorization header.',
                    )
                }}
            </p>
            <div class="flex items-center gap-2">
                <code
                    class="flex-1 truncate rounded-xl bg-muted px-3 py-2 text-sm"
                    data-test="api-url"
                    >{{ apiUrl }}</code
                >
                <Button
                    variant="outline"
                    class="rounded-full"
                    @click="copy('api-url', apiUrl)"
                >
                    <Check v-if="copiedKey === 'api-url'" />
                    <Copy v-else />
                    {{
                        copiedKey === 'api-url'
                            ? trans('Copied')
                            : trans('Copy')
                    }}
                </Button>
            </div>

            <div v-for="example in apiExamples" :key="example.key" class="space-y-2">
                <div class="text-sm font-medium">{{ example.name }}</div>
                <div class="flex items-start gap-2">
                    <pre
                        class="flex-1 overflow-x-auto rounded-xl bg-muted px-3 py-2 text-xs"
                        >{{ example.command }}</pre
                    >
                    <Button
                        variant="outline"
                        size="sm"
                        class="rounded-full"
                        @click="copy(example.key, example.command)"
                    >
                        <Check v-if="copiedKey === example.key" />
                        <Copy v-else />
                        {{
                            copiedKey === example.key
                                ? trans('Copied')
                                : trans('Copy')
                        }}
                    </Button>
                </div>
            </div>

            <Link
                :href="docs()"
                class="mr-4 inline-flex items-center gap-1.5 text-sm text-muted-foreground underline-offset-4 hover:underline"
                data-test="docs-link"
            >
                <BookOpen class="size-3.5" />
                {{ trans('Read the documentation') }}
            </Link>
            <Link
                :href="apiTokensIndex()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground underline-offset-4 hover:underline"
                data-test="api-token-link"
            >
                <KeyRound class="size-3.5" />
                {{ trans('Create an API token') }}
            </Link>
        </section>

        <section class="space-y-3 rounded-2xl border bg-card p-5">
            <div class="font-medium">{{ trans('Connected apps') }}</div>

            <p
                v-if="connections.length === 0"
                class="text-sm text-muted-foreground"
                data-test="no-connections"
            >
                {{ trans('No app connected through OAuth yet.') }}
            </p>

            <ul v-else class="divide-y">
                <li
                    v-for="connection in connections"
                    :key="connection.id"
                    class="flex items-center justify-between gap-3 py-3"
                    data-test="connection"
                >
                    <div class="min-w-0">
                        <div class="truncate font-medium">
                            {{ connection.name }}
                        </div>
                        <div class="text-xs text-muted-foreground">
                            {{ trans('Last used') }}:
                            {{ formatDate(connection.last_used_at) }}
                        </div>
                    </div>
                    <Button
                        variant="outline"
                        size="sm"
                        class="rounded-full"
                        @click="disconnect(connection)"
                    >
                        <Unplug />
                        {{ trans('Disconnect') }}
                    </Button>
                </li>
            </ul>

            <Link
                :href="apiTokensIndex()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground underline-offset-4 hover:underline"
            >
                <KeyRound class="size-3.5" />
                {{ trans('Prefer a manual token? Create one in settings.') }}
            </Link>
        </section>
    </PageContainer>
</template>
