import { AgreementScreen } from '@/features/onboarding/agreement-screen';
import type { AgreementTerms } from '@/features/onboarding/agreement-terms';
import type { Application } from '@/features/onboarding/types';

export default function MerchantAgreement({
    application,
    terms,
    agreement_read,
    code_sent,
    resend_in,
}: {
    application: Application;
    terms: AgreementTerms;
    agreement_read: boolean;
    code_sent: boolean;
    resend_in: number;
}) {
    return (
        <AgreementScreen
            application={application}
            terms={terms}
            agreementRead={agreement_read}
            codeSent={code_sent}
            resendIn={resend_in}
        />
    );
}
