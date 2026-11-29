import type { CodeStepProps } from '@/features/auth/code-step-form';
import { ResetCodeScreen } from '@/features/auth/reset-code-screen';
import merchant from '@/routes/merchant';

export default function ResetCode(props: CodeStepProps) {
    return <ResetCodeScreen {...props} portal="merchant" routes={merchant} />;
}
