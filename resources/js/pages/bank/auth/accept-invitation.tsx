import {
    AcceptInvitationScreen,
    type InvitationDetails,
} from '@/features/auth/accept-invitation-screen';
import bank from '@/routes/bank';

type AcceptInvitationProps = {
    token: string;
    invitation: InvitationDetails;
};

export default function AcceptInvitation(props: AcceptInvitationProps) {
    return <AcceptInvitationScreen routes={bank} {...props} />;
}
