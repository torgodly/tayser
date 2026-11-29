import { AcceptInvitationScreen } from '@/features/auth/accept-invitation-screen';
import type { InvitationDetails } from '@/features/auth/invitation-summary';
import bank from '@/routes/bank';

type AcceptInvitationProps = {
    token: string;
    invitation: InvitationDetails;
};

export default function AcceptInvitation(props: AcceptInvitationProps) {
    return <AcceptInvitationScreen {...props} portal="bank" routes={bank} />;
}
