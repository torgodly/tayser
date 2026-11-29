import { ConfirmScreen } from '@/features/onboarding/confirm-screen';
import type { Application } from '@/features/onboarding/types';

export default function ConfirmApplication({
    application,
    consents,
    resend_in,
}: {
    application: Application;
    consents: string[];
    resend_in: number;
}) {
    return (
        <ConfirmScreen
            application={application}
            consents={consents}
            resendIn={resend_in}
        />
    );
}
