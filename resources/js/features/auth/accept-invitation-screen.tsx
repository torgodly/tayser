import { useTranslation } from 'react-i18next';

import { AuthScreen } from '@/features/auth/auth-screen';
import { NewPasswordForm } from '@/features/auth/new-password-form';
import type { PortalRoutes } from '@/features/auth/portal-routes';

export type InvitationDetails = {
    organization: string;
    role: string;
    branch: string | null;
    phone: string;
    expires_at: string;
};

type AcceptInvitationScreenProps = {
    routes: PortalRoutes;
    token: string;
    invitation: InvitationDetails;
};

/** An invited staff member sees who invites them, as what, and sets a password. */
export function AcceptInvitationScreen({
    routes,
    token,
    invitation,
}: AcceptInvitationScreenProps) {
    const { t } = useTranslation(['auth', 'roles']);
    const role = t(`roles:${invitation.role}`);

    return (
        <AuthScreen
            title={t('invitation.title', {
                organization: invitation.organization,
            })}
            description={t('invitation.description', { role })}
        >
            <ul className="flex flex-col gap-1 text-sm text-muted-foreground">
                {invitation.branch !== null && (
                    <li>
                        {t('invitation.branch', { branch: invitation.branch })}
                    </li>
                )}
                <li>{t('invitation.phone', { phone: invitation.phone })}</li>
            </ul>
            <NewPasswordForm
                action={routes.invitations.accept.form(token)}
                submitLabel={t('invitation.submit')}
            />
        </AuthScreen>
    );
}
