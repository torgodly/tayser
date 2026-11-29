import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { AuthHeading } from '@/components/auth-heading';
import { AuthFrame } from '@/features/auth/auth-frame';
import { LoginForm } from '@/features/auth/login-form';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import {
    SignInNotice,
    type SignInNoticeStatus,
} from '@/features/auth/sign-in-notice';
import { useFlashToast } from '@/hooks/use-flash-toast';
import type { PortalKey } from '@/types/portal';

const NOTICES: SignInNoticeStatus[] = [
    'account_locked',
    'session_expired',
    'password_reset',
];

function isNotice(status: string | null): status is SignInNoticeStatus {
    return NOTICES.some((notice) => notice === status);
}

type LoginScreenProps = {
    portal: PortalKey;
    routes: PortalRoutes;
    applyUrl?: string;
};

/**
 * Sign-in for one portal (MW-0.1, B-0.1, A-0.1): the form, or the result the server flashed after a redirect (locked,
 * session ended, password changed) until the user continues to the form.
 */
export function LoginScreen({ portal, routes, applyUrl }: LoginScreenProps) {
    const { t } = useTranslation('auth');
    const status = usePage().props.flash.status;
    const [dismissed, setDismissed] = useState<string | null>(null);
    const notice = isNotice(status) && dismissed !== status ? status : null;

    useFlashToast({ invitation_accepted: t('status.invitation_accepted') });

    if (notice !== null) {
        return (
            <AuthFrame
                portal={portal}
                title={t(`login.title.${portal}`)}
                variant="result"
                width="wide"
            >
                <SignInNotice
                    portal={portal}
                    routes={routes}
                    status={notice}
                    onContinue={() => setDismissed(notice)}
                />
            </AuthFrame>
        );
    }

    return (
        <AuthFrame portal={portal} title={t(`login.title.${portal}`)}>
            <AuthHeading
                title={t(`login.title.${portal}`)}
                description={t(`login.description.${portal}`)}
            />
            <LoginForm portal={portal} routes={routes} applyUrl={applyUrl} />
        </AuthFrame>
    );
}
