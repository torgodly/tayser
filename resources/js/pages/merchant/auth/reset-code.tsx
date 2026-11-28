import { ResetCodeScreen } from '@/features/auth/reset-code-screen';
import type { CodeStepProps } from '@/features/auth/verify-device-screen';
import merchant from '@/routes/merchant';

export default function ResetCode(props: CodeStepProps) {
    return <ResetCodeScreen routes={merchant} {...props} />;
}
