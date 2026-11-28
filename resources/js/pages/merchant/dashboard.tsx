import { useTranslation } from 'react-i18next';

import {
    DashboardSummary,
    type DashboardProps,
} from '@/features/portal/dashboard-summary';
import { PortalLayout } from '@/layouts/portal-layout';
import merchant from '@/routes/merchant';

export default function Dashboard(props: DashboardProps) {
    const { t } = useTranslation('auth');

    return (
        <PortalLayout
            title={t('dashboard.title')}
            logout={merchant.logout.form()}
            keepAliveUrl={merchant.session.keepAlive.url()}
        >
            <DashboardSummary {...props} />
        </PortalLayout>
    );
}
