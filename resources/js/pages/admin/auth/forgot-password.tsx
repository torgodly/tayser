import { ForgotPasswordScreen } from '@/features/auth/forgot-password-screen';
import admin from '@/routes/admin';

export default function ForgotPassword() {
    return <ForgotPasswordScreen portal="admin" routes={admin} />;
}
