<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BookOpen, Check, Copy } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import GithubLink from '@/components/GithubLink.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import { Button } from '@/components/ui/button';
import { docsFor } from '@/lib/docsContent';
import { trans } from '@/lib/translation';

const props = defineProps<{
    siteUrl: string;
    mcpUrl: string;
    apiUrl: string;
    appUrl: string;
}>();

const page = usePage();
const sections = computed(() =>
    docsFor(page.props.locale, {
        site: props.siteUrl,
        mcp: props.mcpUrl,
        api: props.apiUrl,
    }),
);
const copied = ref<string | null>(null);

async function copy(key: string, text: string) {
    await navigator.clipboard.writeText(text);
    copied.value = key;
    setTimeout(() => {
        if (copied.value === key) {
            copied.value = null;
        }
    }, 2000);
}
</script>

<template>
    <Head :title="trans('Documentation')">
        <meta
            name="description"
            head-key="description"
            content="OpenContext documentation: connect AI agents through MCP and OAuth, use the REST API, search with RAG and manage teams."
        />
    </Head>

    <div class="min-h-screen bg-background text-foreground">
        <header
            class="sticky top-0 z-30 border-b bg-background/80 backdrop-blur"
        >
            <div
                class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-3 px-4"
            >
                <Link
                    :href="appUrl"
                    class="flex items-center gap-2 font-semibold"
                >
                    <AppLogoIcon class="size-6 fill-current" />
                    OpenContext
                    <span
                        class="hidden items-center gap-1 text-sm font-normal text-muted-foreground sm:inline-flex"
                    >
                        <BookOpen class="size-4" />
                        {{ trans('Documentation') }}
                    </span>
                </Link>
                <div class="flex items-center gap-2">
                    <GithubLink />
                    <LocaleSwitcher />
                    <Button as-child class="rounded-full" size="sm">
                        <Link :href="appUrl">{{ trans('Open app') }}</Link>
                    </Button>
                </div>
            </div>
        </header>

        <div class="mx-auto flex max-w-6xl gap-10 px-4 py-8 md:py-12">
            <nav
                class="sticky top-24 hidden h-fit w-56 shrink-0 space-y-1 text-sm md:block"
                :aria-label="trans('Documentation')"
            >
                <a
                    v-for="section in sections"
                    :key="section.id"
                    :href="`#${section.id}`"
                    class="block rounded-lg px-3 py-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                >
                    {{ section.title }}
                </a>
            </nav>

            <main class="min-w-0 flex-1 space-y-12">
                <div>
                    <h1
                        class="text-3xl font-semibold tracking-tight md:text-5xl"
                    >
                        {{ trans('Documentation') }}
                    </h1>
                    <p class="mt-3 max-w-2xl text-muted-foreground">
                        {{
                            trans(
                                'Everything you need to connect AI agents to your context.',
                            )
                        }}
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2 md:hidden">
                        <a
                            v-for="section in sections"
                            :key="section.id"
                            :href="`#${section.id}`"
                            class="rounded-full border px-3 py-1 text-xs text-muted-foreground"
                        >
                            {{ section.title }}
                        </a>
                    </div>
                </div>

                <section
                    v-for="section in sections"
                    :id="section.id"
                    :key="section.id"
                    class="scroll-mt-24 space-y-4"
                >
                    <h2 class="text-2xl font-semibold tracking-tight">
                        {{ section.title }}
                    </h2>

                    <template
                        v-for="(block, index) in section.blocks"
                        :key="index"
                    >
                        <p
                            v-if="block.type === 'p'"
                            class="max-w-3xl leading-relaxed text-muted-foreground"
                        >
                            {{ block.text }}
                        </p>

                        <ul
                            v-else-if="block.type === 'list'"
                            class="max-w-3xl list-disc space-y-1 pl-5 text-muted-foreground"
                        >
                            <li v-for="item in block.items" :key="item">
                                {{ item }}
                            </li>
                        </ul>

                        <div
                            v-else-if="block.type === 'code'"
                            class="space-y-1.5"
                        >
                            <div
                                v-if="block.label"
                                class="text-sm font-medium"
                            >
                                {{ block.label }}
                            </div>
                            <div class="flex items-start gap-2">
                                <pre
                                    class="min-w-0 flex-1 overflow-x-auto rounded-xl bg-muted px-3 py-2 text-xs"
                                    >{{ block.code }}</pre
                                >
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="rounded-full"
                                    @click="
                                        copy(`${section.id}-${index}`, block.code)
                                    "
                                >
                                    <Check
                                        v-if="copied === `${section.id}-${index}`"
                                    />
                                    <Copy v-else />
                                    {{
                                        copied === `${section.id}-${index}`
                                            ? trans('Copied')
                                            : trans('Copy')
                                    }}
                                </Button>
                            </div>
                        </div>

                        <div
                            v-else-if="block.type === 'table'"
                            class="overflow-x-auto rounded-2xl border"
                        >
                            <table class="w-full text-left text-sm">
                                <thead class="bg-muted/50">
                                    <tr>
                                        <th
                                            v-for="cell in block.head"
                                            :key="cell"
                                            class="px-4 py-2 font-medium"
                                        >
                                            {{ cell }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr v-for="row in block.rows" :key="row[0]">
                                        <td class="px-4 py-2 align-top font-medium">
                                            {{ row[0] }}
                                        </td>
                                        <td
                                            class="px-4 py-2 font-mono text-xs break-words text-muted-foreground"
                                        >
                                            {{ row[1] }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </section>
            </main>
        </div>
    </div>
</template>
