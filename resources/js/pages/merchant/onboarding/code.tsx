import { CodeScreen } from '@/features/onboarding/code-screen';

export default function ApplyCode({
    phone,
    resend_in,
}: {
    phone: string;
    resend_in: number;
}) {
    return <CodeScreen phone={phone} resendIn={resend_in} />;
}
