import {
    AcceptInvitationScreen,
    type InvitationDetails,
} from '@/features/auth/accept-invitation-screen';
import merchant from '@/routes/merchant';

type AcceptInvitationProps = {
    token: string;
    invitation: InvitationDetails;
};

export default function AcceptInvitation(props: AcceptInvitationProps) {
    return <AcceptInvitationScreen routes={merchant} {...props} />;
}
