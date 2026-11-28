import { usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

const KNOWN_STATUSES = [
    'session_expired',
    'invitation_accepted',
    'password_reset',
    'code_resent',
];

/** The one-time status the server flashed after a redirect (session expired, password changed, …). */
export function StatusMessage() {
    const { t } = useTranslation('auth');
    const { status } = usePage().props.flash;

    if (status === null || !KNOWN_STATUSES.includes(status)) {
        return null;
    }

    return (
        <p
            role="status"
            className="rounded-lg bg-muted p-3 text-sm text-foreground"
        >
            {t(`status.${status}`)}
        </p>
    );
}
