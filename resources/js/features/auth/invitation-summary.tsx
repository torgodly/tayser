import { useTranslation } from 'react-i18next';

import { InfoRows } from '@/components/info-rows';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { formatDate } from '@/lib/format';
import type { PortalKey } from '@/types/portal';

export type InvitationDetails = {
    organization: string;
    role: string;
    branch: string | null;
    phone: string;
    expires_at: string;
    inviter: { name: string; role: string | null };
};

/**
 * Who invites and to what (MW-0.3 «قبول دعوة موظف»): the organisation (Avatar xl initials, Heading/MD name, the
 * inviter line), then the role, branch, what the role can do and the invitation's expiry.
 */
export function InvitationSummary({
    portal,
    invitation,
}: {
    portal: PortalKey;
    invitation: InvitationDetails;
}) {
    const { t, i18n } = useTranslation(['auth', 'roles']);
    const inviterRole =
        invitation.inviter.role === null
            ? null
            : t(`roles:${invitation.inviter.role}`);
    const rows = [
        { label: t('invitation.role'), value: t(`roles:${invitation.role}`) },
        ...(invitation.branch === null
            ? []
            : [{ label: t('invitation.branch'), value: invitation.branch }]),
        {
            label: t('invitation.permissions'),
            value: t(`invitation.scope.${invitation.role}`),
        },
        {
            label: t('invitation.valid_until'),
            value: formatDate(invitation.expires_at, i18n.language, {
                dateStyle: 'long',
            }),
        },
    ];

    return (
        <>
            <div className="flex w-full flex-col items-center gap-2 text-center">
                <Avatar size="xl" className="border border-border-subtle">
                    <AvatarFallback>
                        {Array.from(invitation.organization)[0]}
                    </AvatarFallback>
                </Avatar>
                <p className="text-xl font-bold text-foreground">
                    {invitation.organization}
                </p>
                <p className="text-sm text-foreground-secondary">
                    {inviterRole === null
                        ? t('invitation.invited_by_unknown')
                        : t(`invitation.invited_by.${portal}`, {
                              name: invitation.inviter.name,
                              role: inviterRole,
                          })}
                </p>
            </div>
            <InfoRows rows={rows} />
        </>
    );
}
