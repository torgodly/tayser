import { AcceptInvitationScreen } from '@/features/auth/accept-invitation-screen';
import type { InvitationDetails } from '@/features/auth/invitation-summary';
import merchant from '@/routes/merchant';

type AcceptInvitationProps = {
    token: string;
    invitation: InvitationDetails;
};

export default function AcceptInvitation(props: AcceptInvitationProps) {
    return (
        <AcceptInvitationScreen
            {...props}
            portal="merchant"
            routes={merchant}
        />
    );
}
