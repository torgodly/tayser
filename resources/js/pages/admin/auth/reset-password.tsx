import { ResetPasswordScreen } from '@/features/auth/reset-password-screen';
import admin from '@/routes/admin';

export default function ResetPassword() {
    return <ResetPasswordScreen portal="admin" routes={admin} />;
}
