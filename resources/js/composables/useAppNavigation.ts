import { usePage } from '@inertiajs/vue3';
import {
    Bell,
    LayoutGrid,
    Library,
    Plug,
    UsersRound,
} from '@lucide/vue';
import type { ComputedRef } from 'vue';
import { computed } from 'vue';
import { dashboard } from '@/routes';
import { index as contextBasesIndex } from '@/routes/context-bases';
import { index as integrationsIndex } from '@/routes/integrations';
import { index as notificationsIndex } from '@/routes/notifications';
import { index as teamsIndex } from '@/routes/teams';
import type { NavItem } from '@/types';

export function useMainNavigation(): ComputedRef<NavItem[]> {
    const page = usePage();

    return computed(() => [
        { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
        {
            title: 'Context bases',
            href: contextBasesIndex(),
            icon: Library,
        },
        { title: 'Teams', href: teamsIndex(), icon: UsersRound },
        { title: 'Integrations', href: integrationsIndex(), icon: Plug },
        {
            title: 'Notifications',
            href: notificationsIndex(),
            icon: Bell,
            badge: page.props.unreadNotificationsCount,
        },
    ]);
}
