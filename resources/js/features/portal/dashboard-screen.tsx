import { DashboardSquare01Icon } from '@hugeicons/core-free-icons';
import { usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { EmptyState } from '@/components/empty-state';
import { PanelPage } from '@/components/panel-page';
import { formatDate } from '@/lib/format';

export type DashboardProps = {
    organization: string;
    branch: string | null;
};

/**
 * A portal's empty dashboard inside the shell: «صباح الخير يا …» with the organization, branch and today's date
 * (B-1.0, A-1.0, MW-1.0 header), and an empty state until each portal's dashboard ships.
 */
export function DashboardScreen({ organization, branch }: DashboardProps) {
    const { t, i18n } = useTranslation('shell');
    const { user } = usePage().props.auth;
    const firstName = user?.name.split(' ')[0] ?? '';
    const today = formatDate(new Date().toISOString(), i18n.language, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        timeZone: 'Africa/Tripoli',
    });

    return (
        <PanelPage
            title={t('dashboard.greeting', { name: firstName })}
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
