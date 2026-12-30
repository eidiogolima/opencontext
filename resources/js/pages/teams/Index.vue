<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ArrowUpRight, Check, UsersRound } from '@lucide/vue';
import CurrentTeamController from '@/actions/App/Http/Controllers/Teams/CurrentTeamController';
import TeamController from '@/actions/App/Http/Controllers/Teams/TeamController';
import Heading from '@/components/Heading.vue';
import PageContainer from '@/components/PageContainer.vue';
import PaginationControls from '@/components/PaginationControls.vue';
import CreateTeamCard from '@/components/teams/CreateTeamCard.vue';
import { Button } from '@/components/ui/button';
import { contextBaseColorHex } from '@/lib/contextBaseColors';
import { teamRoleLabel } from '@/lib/teamRoles';
import { trans } from '@/lib/translation';
import { index } from '@/routes/teams';
import type { PaginatedResource, Team } from '@/types';
import type { ContextBaseColor } from '@/types/context-base';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Teams', href: index() }],
    },
});

defineProps<{
    teams: PaginatedResource<Team>;
}>();

const palette: ContextBaseColor[] = ['lilac', 'green', 'orange', 'blue', 'coral'];

const memberCount = (count: number): string =>
    trans(count === 1 ? ':count member' : ':count members', { count });

const colorFor = (team: Team): string =>
    contextBaseColorHex[palette[team.id % palette.length]];
</script>

<template>
    <Head :title="trans('Teams')" />

    <PageContainer class="gap-8">
        <Heading
            :title="trans('Teams')"
            :description="
                trans('Teams you belong to and the one you are working on.')
            "
        />

        <div
            v-if="teams.data.length"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >
            <div
                v-for="team in teams.data"
                :key="team.id"
                class="relative flex min-h-48 min-w-0 flex-col justify-between rounded-[2rem] p-6 text-[#1a1a1a]"
                :class="{ 'ring-2 ring-white/80 ring-offset-2 ring-offset-background': team.is_current }"
                :style="{ backgroundColor: colorFor(team) }"
                data-test="team-card"
            >
                <div class="flex items-start justify-between gap-3">
                    <span
                        class="flex size-10 items-center justify-center rounded-full bg-[#1a1a1a]/10"
                    >
                        <UsersRound class="size-5" />
                    </span>
                    <span
                        v-if="team.is_current"
                        class="flex items-center gap-1 rounded-full bg-[#1a1a1a] px-3 py-1 font-mono text-[11px] font-bold tracking-wider text-white uppercase"
                    >
                        <Check class="size-3" />
                        {{ trans('Current') }}
                    </span>
                </div>

                <div class="mt-6 min-w-0">
                    <h2
                        class="truncate text-2xl font-semibold tracking-tighter"
                    >
                        {{ team.name }}
                    </h2>
                    <p
                        class="mt-2 font-mono text-[11px] font-bold tracking-wider uppercase opacity-60"
                    >
                        <template v-if="team.role">
                            {{ teamRoleLabel(team.role) }} ·
                        </template>
                        {{ memberCount(team.users_count ?? 0) }}
                    </p>

                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        <Form
                            v-if="!team.is_current"
                            v-bind="CurrentTeamController.update.form(team.id)"
                            :options="{ preserveScroll: true }"
                            v-slot="{ processing }"
                        >
                            <Button
                                type="submit"
                                size="sm"
                                class="rounded-full bg-[#1a1a1a] text-white hover:bg-[#1a1a1a]/85"
                                :disabled="processing"
                                data-test="switch-team-button"
                            >
                                {{ trans('Switch') }}
                            </Button>
                        </Form>
                        <Button
                            size="sm"
                            variant="ghost"
                            class="rounded-full bg-[#1a1a1a]/10 text-[#1a1a1a] hover:bg-[#1a1a1a]/20 hover:text-[#1a1a1a]"
                            as-child
                        >
                            <Link
                                :href="TeamController.show.url(team.id)"
                                data-test="manage-team-link"
                            >
                                {{ trans('Manage') }}
                                <ArrowUpRight class="size-4" />
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-else
            class="flex flex-col items-center gap-3 rounded-[2rem] border border-dashed px-6 py-16 text-center"
        >
            <span
                class="flex size-12 items-center justify-center rounded-full bg-[#d6adf2] text-[#1a1a1a]"
            >
                <UsersRound class="size-6" />
            </span>
            <p class="max-w-md text-sm text-muted-foreground">
                {{ trans('You do not belong to any team yet.') }}
            </p>
        </div>

        <PaginationControls :paginator="teams" />

        <CreateTeamCard />
    </PageContainer>
</template>
