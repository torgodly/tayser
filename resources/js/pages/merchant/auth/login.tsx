import { LoginScreen } from '@/features/auth/login-screen';
import merchant from '@/routes/merchant';

export default function Login() {
    return (
        <LoginScreen
            portal="merchant"
            routes={merchant}
            applyUrl={merchant.apply.url()}
        />
    );
}
