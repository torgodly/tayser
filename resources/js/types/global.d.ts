import type { Auth } from '@/types/auth';
import type { PortalInfo } from '@/types/portal';
import type { Shell, ShellCounts } from '@/types/shell';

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
            support_phone: string | null;
            flash: { status: string | null };
            shell: Shell | null;
            shell_counts?: ShellCounts | null;
            [key: string]: unknown;
        };
    }
}
