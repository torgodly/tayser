import { InvitationUnavailableScreen } from '@/features/auth/invitation-unavailable-screen';
import bank from '@/routes/bank';

export default function InvitationUnavailable(props: {
    reason: 'expired' | 'accepted';
}) {
    return (
        <InvitationUnavailableScreen {...props} portal="bank" routes={bank} />
    );
}
