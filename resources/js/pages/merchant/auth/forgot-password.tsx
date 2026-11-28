import { ForgotPasswordScreen } from '@/features/auth/forgot-password-screen';
import merchant from '@/routes/merchant';

export default function ForgotPassword() {
    return <ForgotPasswordScreen routes={merchant} />;
}
