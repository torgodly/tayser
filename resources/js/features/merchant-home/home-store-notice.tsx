import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import {
    Alert,
    AlertActions,
    AlertDescription,
    AlertTitle,
    alertActionVariants,
} from '@/components/ui/alert';
import merchant from '@/routes/merchant';

import type { MerchantHomeProps } from './types';

/**
 * The store's state above the home (MW-1.0 «المتجر قيد التفعيل» 4103:43470, «المتجر موقوف» 4113:17834): what is
 * happening, what still works, and the way to support. Nothing for an active store.
 */
export function HomeStoreNotice({
    store,
}: {
    store: MerchantHomeProps['store'];
}) {
    const { t } = useTranslation('home');

    if (store.status === 'active') {
        return null;
    }

    const pending = store.status === 'pending_activation';

    return (
        <Alert tone={pending ? 'warning' : 'danger'}>
            <AlertTitle>
                {t(pending ? 'store.pending_title' : 'store.suspended_title')}
            </AlertTitle>
            <AlertDescription>
                {t(
                    pending
                        ? 'store.pending_description'
                        : 'store.suspended_description',
                )}
            </AlertDescription>
            {!pending && store.suspension_reason !== null && (
                <AlertDescription>
                    {t('store.suspended_reason', {
                        reason: store.suspension_reason,
                    })}
                </AlertDescription>
            )}
            {!pending && (
                <AlertActions>
                    <Link
                        href={merchant.help.url()}
                        className={alertActionVariants()}
                    >
                        {t('store.support')}
                    </Link>
                </AlertActions>
            )}
        </Alert>
    );
}
