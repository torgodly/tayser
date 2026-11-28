import type { Auth } from '@/types/auth';
import type { PortalInfo } from '@/types/portal';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            locale: string;
            dir: 'ltr' | 'rtl';
            translations: import('i18next').ResourceLanguage;
            portal: PortalInfo | null;
            flash: { status: string | null };
            [key: string]: unknown;
        };
    }
}
