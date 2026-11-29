import { usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { buttonVariants } from '@/components/ui/button';

/**
 * «تواصل مع الدعم» (Ghost lg) on the public result screens: calls Tayser support. Hidden until the support phone is
 * configured (SUPPORT_PHONE), so it never leads nowhere.
 */
export function SupportLink() {
    const { t } = useTranslation('auth');
    const phone = usePage().props.support_phone;

    if (phone === null || phone === '') {
        return null;
    }

    return (
        <a
            href={`tel:${phone}`}
            className={buttonVariants({ variant: 'ghost', size: 'lg' })}
        >
            {t('support')}
        </a>
    );
}
