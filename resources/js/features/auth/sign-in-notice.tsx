import {
    CheckmarkCircle02Icon,
    LockKeyIcon,
    SquareLock02Icon,
} from '@hugeicons/core-free-icons';
import { Link, usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultPanel } from '@/components/result-panel';
import { Button, buttonVariants } from '@/components/ui/button';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import { SupportLink } from '@/components/support-link';
import type { PortalKey } from '@/types/portal';

export type SignInNoticeStatus =
    | 'account_locked'
    | 'session_expired'
    | 'password_reset';

type SignInNoticeProps = {
    portal: PortalKey;
    routes: PortalRoutes;
    status: SignInNoticeStatus;
    /** Shows the sign-in form again. */
    onContinue: () => void;
};

/**
 * The sign-in page's result states: «الحساب مقفول» (5 wrong passwords, 15 minutes, with the way to a new password),
 * «انتهت الجلسة» (idle timeout; the page is restored after signing in) and «تم تغيير كلمة المرور».
 */
export function SignInNotice({
    portal,
    routes,
    status,
    onContinue,
}: SignInNoticeProps) {
    const { t } = useTranslation('auth');
    const minutes = usePage().props.portal?.idle_timeout_minutes ?? 30;
    const protects = t(`protects.${portal}`);

    if (status === 'account_locked') {
        return (
            <ResultPanel
                layout="screen"
                tone="danger"
                icon={LockKeyIcon}
                title={t('locked.title')}
                description={t('locked.description', { protects })}
                live
                actions={
                    <>
                        <Link
                            href={routes.password.request()}
                            className={buttonVariants({ size: 'lg' })}
                        >
                            {t('locked.change_password')}
                        </Link>
                        <SupportLink />
                    </>
                }
            />
        );
    }

    const expired = status === 'session_expired';

    return (
        <ResultPanel
            layout="screen"
            tone={expired ? 'info' : 'success'}
            icon={expired ? SquareLock02Icon : CheckmarkCircle02Icon}
            title={t(expired ? 'expired.title' : 'reset_done.title')}
            description={
                expired
                    ? t('expired.description', { minutes, protects })
                    : t('reset_done.description')
            }
            actions={
                <Button size="lg" onClick={onContinue}>
                    {t(expired ? 'expired.action' : 'reset_done.action')}
                </Button>
            }
        />
    );
}
