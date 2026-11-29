import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { AuthShell } from '@/components/auth-shell';
import type { PortalKey } from '@/types/portal';

type AuthFrameProps = {
    portal: PortalKey;
    title: string;
    /** `result` screens (locked, session ended, password changed, invitation expired) use the short brand panel. */
    variant?: 'form' | 'result';
    width?: 'narrow' | 'wide';
    children: ReactNode;
};

/**
 * One portal's public frame: the shared AuthShell with that portal's brand panel copy (MW-0.x, B-0.x, A-0.x).
 */
export function AuthFrame({
    portal,
    title,
    variant = 'form',
    width = 'narrow',
    children,
}: AuthFrameProps) {
    const { t } = useTranslation('auth');
    const brand =
        variant === 'result'
            ? {
                  title: t(`brand.result.${portal}.title`),
                  description: t(`brand.result.${portal}.description`),
              }
            : {
                  title: t(`brand.${portal}.title`),
                  description: t(`brand.${portal}.description`),
                  lines: [1, 2, 3].map((line) =>
                      t(`brand.${portal}.line_${line}`),
                  ),
              };

    return (
        <AuthShell title={title} brand={brand} width={width}>
            {children}
        </AuthShell>
    );
}
