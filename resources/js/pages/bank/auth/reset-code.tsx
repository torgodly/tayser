import type { CodeStepProps } from '@/features/auth/code-step-form';
import { ResetCodeScreen } from '@/features/auth/reset-code-screen';
import bank from '@/routes/bank';

export default function ResetCode(props: CodeStepProps) {
    return <ResetCodeScreen {...props} portal="bank" routes={bank} />;
}
