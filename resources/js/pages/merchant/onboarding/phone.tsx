import { PhoneScreen } from '@/features/onboarding/phone-screen';

export default function ApplyPhone({
    registered_phone,
}: {
    registered_phone: string | null;
}) {
    return <PhoneScreen registeredPhone={registered_phone} />;
}
