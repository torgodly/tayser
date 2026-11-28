import {
    AcceptInvitationScreen,
    type InvitationDetails,
} from '@/features/auth/accept-invitation-screen';
import admin from '@/routes/admin';

type AcceptInvitationProps = {
    token: string;
    invitation: InvitationDetails;
};

export default function AcceptInvitation(props: AcceptInvitationProps) {
    return <AcceptInvitationScreen routes={admin} {...props} />;
}
