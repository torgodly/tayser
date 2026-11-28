import { useTranslation } from 'react-i18next';

import { PortalChooser } from '@/features/portal/portal-chooser';
import admin from '@/routes/admin';
import bank from '@/routes/bank';
import merchant from '@/routes/merchant';

export default function PortalChooserPage() {
    const { t } = useTranslation('auth');

    return (
        <PortalChooser
            title={t('chooser.title')}
            portals={[
                { key: 'merchant', href: merchant.login() },
                { key: 'bank', href: bank.login() },
                { key: 'admin', href: admin.login() },
            ]}
        />
    );
}
