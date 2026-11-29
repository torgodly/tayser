import {
    AgreementScreen,
    type AgreementTerms,
} from '@/features/onboarding/agreement-screen';
import type { Application } from '@/features/onboarding/types';

export default function MerchantAgreement({
    application,
    terms,
    code_sent,
    resend_in,
}: {
    application: Application;
    terms: AgreementTerms;
    code_sent: boolean;
    resend_in: number;
}) {
    return (
        <AgreementScreen
            application={application}
            terms={terms}
            codeSent={code_sent}
            resendIn={resend_in}
        />
    );
}
