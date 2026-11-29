import type { CodeStepProps } from '@/features/auth/code-step-form';
import { ResetCodeScreen } from '@/features/auth/reset-code-screen';
import admin from '@/routes/admin';

export default function ResetCode(props: CodeStepProps) {
    return <ResetCodeScreen {...props} portal="admin" routes={admin} />;
}
