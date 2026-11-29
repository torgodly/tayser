import { Form, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { AuthHeading } from '@/components/auth-heading';
import { PasswordInputField } from '@/components/password-input-field';
import { buttonVariants } from '@/components/ui/button';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { AuthFrame } from '@/features/auth/auth-frame';
import {
    InvitationSummary,
    type InvitationDetails,
} from '@/features/auth/invitation-summary';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import { SubmitButton } from '@/features/auth/submit-button';
import type { PortalKey } from '@/types/portal';
import { focusFirstError } from '@/lib/focus-first-error';

type AcceptInvitationScreenProps = {
    portal: PortalKey;
    routes: PortalRoutes;
    token: string;
    invitation: InvitationDetails;
};

/**
 * MW-0.3 / B-0.3 / A-0.3 «قبول دعوة»: the invitee sees the organisation, role and branch, their (locked) phone,
 * chooses a password (one field with the show/hide toggle, as drawn; 6 characters at least, D9) and joins; «رفض الدعوة» leaves without accepting (the link stays valid until it expires).
 */
export function AcceptInvitationScreen({
    portal,
    routes,
    token,
    invitation,
}: AcceptInvitationScreenProps) {
    const { t } = useTranslation('auth');

    return (
        <AuthFrame
            portal={portal}
            title={t(`invitation.title.${portal}`)}
            width="wide"
        >
            <AuthHeading title={t(`invitation.title.${portal}`)} />
            <InvitationSummary portal={portal} invitation={invitation} />
            <Form
                onError={() => focusFirstError()}
                noValidate
                {...routes.invitations.accept.form(token)}
                resetOnError
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <Field>
                            <FieldLabel htmlFor="invited-phone">
                                {t('invitation.phone')}
                            </FieldLabel>
                            <Input
                                id="invited-phone"
                                size="lg"
                                dir="ltr"
                                value={invitation.phone}
                                disabled
                                readOnly
                                className="text-end"
                            />
                        </Field>
                        <PasswordInputField
                            label={t('invitation.password')}
                            name="password"
                            autoComplete="new-password"
                            size="lg"
                            error={errors.password ?? errors.token}
                        />
                        <div className="flex w-full gap-3 *:flex-1">
                            <SubmitButton processing={processing}>
                                {t('invitation.submit')}
                            </SubmitButton>
                            <Link
                                href={routes.login()}
                                className={buttonVariants({
                                    variant: 'ghost',
                                    size: 'lg',
                                })}
                            >
                                {t('invitation.decline')}
                            </Link>
                        </div>
                    </>
                )}
            </Form>
        </AuthFrame>
    );
}
