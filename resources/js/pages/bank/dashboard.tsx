import { useTranslation } from 'react-i18next';

import {
    DashboardSummary,
    type DashboardProps,
} from '@/features/portal/dashboard-summary';
import { PortalLayout } from '@/layouts/portal-layout';
import bank from '@/routes/bank';

export default function Dashboard(props: DashboardProps) {
    const { t } = useTranslation('auth');

    return (
        <PortalLayout
            title={t('dashboard.title')}
            logout={bank.logout.form()}
            keepAliveUrl={bank.session.keepAlive.url()}
        >
            <DashboardSummary {...props} />
        </PortalLayout>
    );
}
