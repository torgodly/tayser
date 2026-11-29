import { TimeQuarterPassIcon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultPanel } from '@/components/result-panel';
import { buttonVariants } from '@/components/ui/button';
import { AuthFrame } from '@/features/auth/auth-frame';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import type { PortalKey } from '@/types/portal';

type InvitationUnavailableScreenProps = {
    portal: PortalKey;
    routes: PortalRoutes;
    reason: 'expired' | 'accepted';
};

/** MW-0.3 / B-0.3 / A-0.3 «الدعوة منتهية»: the link is valid 7 days and once; back to sign-in. */
export function InvitationUnavailableScreen({
    portal,
    routes,
    reason,
}: InvitationUnavailableScreenProps) {
    const { t } = useTranslation('auth');
    const title =
        reason === 'expired'
            ? t('invitation_expired.title')
            : t('invitation_expired.accepted_title');

    return (
        <AuthFrame portal={portal} title={title} variant="result" width="wide">
            <ResultPanel
                layout="screen"
                tone="warning"
                icon={TimeQuarterPassIcon}
                title={title}
                description={
                    reason === 'expired'
                        ? t(`invitation_expired.description.${portal}`)
                        : t('invitation_expired.accepted_description')
                }
                actions={
                    <Link
                        href={routes.login()}
                        className={buttonVariants({ size: 'lg' })}
                    >
                        {t('invitation_expired.action')}
                    </Link>
                }
            />
        </AuthFrame>
    );
}
