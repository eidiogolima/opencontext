import { usePage } from '@inertiajs/vue3';
import {
    Bell,
    Bug,
    LayoutGrid,
    Library,
    Mail,
    Plug,
    Users,
    UsersRound,
} from '@lucide/vue';
import type { ComputedRef } from 'vue';
import { computed } from 'vue';
import { dashboard } from '@/routes';
import { index as contextBasesIndex } from '@/routes/context-bases';
import { index as adminIntegrationsIndex } from '@/routes/admin/integrations';
import { index as integrationsIndex } from '@/routes/integrations';
import { index as emailTemplatesIndex } from '@/routes/admin/email-templates';
import { index as errorLogsIndex } from '@/routes/admin/error-logs';
import { index as usersIndex } from '@/routes/admin/users';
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

export function useAdminNavigation(): ComputedRef<NavItem[]> {
    const page = usePage();

    return computed(() => [
        { title: 'Users', href: usersIndex(), icon: Users },
        { title: 'Email templates', href: emailTemplatesIndex(), icon: Mail },
        { title: 'Integrations', href: adminIntegrationsIndex(), icon: Plug },
        {
            title: 'Error logs',
            href: errorLogsIndex(),
            icon: Bug,
            badge: page.props.openErrorLogsCount,
        },
    ]);
}
