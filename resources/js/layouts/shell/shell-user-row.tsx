import { Logout03Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { initialsOf } from '@/lib/person-name';

import { useShell } from './shell-context';
import { ShellUserMenu } from './shell-user-menu';

/**
 * The tree panel's user row (2174:2522): border-top Border/Subtle, pt10, px4, gap10; avatar 32 (Brand-Subtle,
 * Body/XS/Bold initials), name Body/SM/Bold over role · branch Body/XS/Medium, and the 18 px logout-03 at the inline end.
 */
export function ShellUserRow() {
    const { t } = useTranslation(['shell', 'roles']);
    const { user, shell, requestSignOut } = useShell();
    const role = user.role === null ? null : t(`roles:${user.role}`);
    const branch = shell.context.branch;
    const detail =
        role !== null && branch !== null
            ? t('user.role_branch', { role, branch })
            : (role ?? branch);

    return (
        <div className="flex shrink-0 items-center gap-2.5 border-t border-border-subtle px-1 pt-2.5">
            <ShellUserMenu
                onSignOut={requestSignOut}
                trigger={
                    <button
                        type="button"
                        className="-m-1 flex min-w-0 flex-1 items-center gap-2.5 rounded-md p-1 text-start outline-none hover:bg-nav-hover focus-visible:shadow-focus"
                    >
                        <span
                            aria-hidden="true"
                            className="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-subtle text-2xs font-bold text-brand-subtle-foreground"
                        >
                            {initialsOf(user.name)}
                        </span>
                        <span className="flex min-w-0 flex-1 flex-col">
                            <span className="truncate text-xs font-bold text-foreground">
                                {user.name}
                            </span>
                            {detail !== null && (
                                <span className="truncate text-2xs font-medium text-muted-foreground">
                                    {detail}
                                </span>
                            )}
                        </span>
                    </button>
                }
            />
            <button
                type="button"
                onClick={requestSignOut}
                aria-label={t('user.sign_out')}
                className="relative flex shrink-0 rounded-xs text-icon-secondary outline-none after:absolute after:-inset-1 hover:text-icon focus-visible:shadow-focus"
            >
                <Icon icon={Logout03Icon} size={18} />
            </button>
        </div>
    );
}
