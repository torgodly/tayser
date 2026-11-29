import { InvitationUnavailableScreen } from '@/features/auth/invitation-unavailable-screen';
import admin from '@/routes/admin';

export default function InvitationUnavailable(props: {
    reason: 'expired' | 'accepted';
}) {
    return (
        <InvitationUnavailableScreen {...props} portal="admin" routes={admin} />
    );
}
