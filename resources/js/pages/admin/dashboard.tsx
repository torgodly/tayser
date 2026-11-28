import { useTranslation } from 'react-i18next';

import {
    DashboardSummary,
    type DashboardProps,
} from '@/features/portal/dashboard-summary';
import { PortalLayout } from '@/layouts/portal-layout';
import admin from '@/routes/admin';

export default function Dashboard(props: DashboardProps) {
    const { t } = useTranslation('auth');

    return (
        <PortalLayout
            title={t('dashboard.title')}
            logout={admin.logout.form()}
            keepAliveUrl={admin.session.keepAlive.url()}
        >
            <DashboardSummary {...props} />
        </PortalLayout>
    );
}
