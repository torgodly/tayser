import { ResetPasswordScreen } from '@/features/auth/reset-password-screen';
import merchant from '@/routes/merchant';

export default function ResetPassword() {
    return <ResetPasswordScreen portal="merchant" routes={merchant} />;
}
