import { ResetCodeScreen } from '@/features/auth/reset-code-screen';
import type { CodeStepProps } from '@/features/auth/verify-device-screen';
import admin from '@/routes/admin';

export default function ResetCode(props: CodeStepProps) {
    return <ResetCodeScreen routes={admin} {...props} />;
}
