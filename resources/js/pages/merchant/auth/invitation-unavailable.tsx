import { InvitationUnavailableScreen } from '@/features/auth/invitation-unavailable-screen';
import merchant from '@/routes/merchant';

export default function InvitationUnavailable(props: {
    reason: 'expired' | 'accepted';
}) {
    return (
        <InvitationUnavailableScreen
            {...props}
            portal="merchant"
            routes={merchant}
        />
    );
}
