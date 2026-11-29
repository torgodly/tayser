import { DashboardSquare01Icon } from '@hugeicons/core-free-icons';
import { usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { EmptyState } from '@/components/empty-state';
import { PanelPage } from '@/components/panel-page';
import { formatDate } from '@/lib/format';
import { givenName } from '@/lib/person-name';

export type DashboardProps = {
    organization: string;
    branch: string | null;
};

/** The hour in Tripoli, where every portal user works. */
function tripoliHour(now: Date): number {
    return Number(
        new Intl.DateTimeFormat('en-GB', {
            hour: 'numeric',
            hourCycle: 'h23',
            timeZone: 'Africa/Tripoli',
        }).format(now),
    );
}

/**
 * A portal's empty dashboard inside the shell: «صباح الخير يا …» (before noon in Tripoli, «مساء الخير» after) with
 * the user's given name (compound names kept whole), the organization, branch and today's date (B-1.0, A-1.0, MW-1.0
 * header), and an empty state until each portal's dashboard ships. The document title is the page's name.
 */
export function DashboardScreen({ organization, branch }: DashboardProps) {
    const { t, i18n } = useTranslation('shell');
    const { auth, portal } = usePage().props;
    const name = givenName(auth.user?.name ?? '');
    const greeting =
        tripoliHour(new Date()) < 12
            ? 'dashboard.greeting'
            : 'dashboard.greeting_evening';
    const today = formatDate(new Date().toISOString(), i18n.language, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        timeZone: 'Africa/Tripoli',
    });

    return (
        <PanelPage
            title={t(greeting, { name })}
            pageName={
                portal === null ? undefined : t(`items.${portal.key}.dashboard`)
            }
            icon={DashboardSquare01Icon}
            description={[organization, branch, today]
                .filter((part) => part !== null)
                .join(' · ')}
            contentClassName="items-center justify-center"
        >
            <EmptyState
                size="page"
                icon={DashboardSquare01Icon}
                title={t('dashboard.empty_title')}
                description={t('dashboard.empty_description')}
            />
        </PanelPage>
    );
}
