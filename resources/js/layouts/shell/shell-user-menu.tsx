import { usePage } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { useTranslation } from 'react-i18next';

import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { toast } from '@/components/ui/sonner';
import { postForm } from '@/lib/http';
import { update as updateLocale } from '@/routes/locale';

import { FOCUS_PAGE_AFTER_RELOAD } from './page-change-announcer';
import { useShell } from './shell-context';

const locales = ['ar', 'en'] as const;

const detail = 'px-2.5 pb-1.5 text-sm font-medium text-foreground';

/**
 * Saves the language, then reloads the page in it (the direction, fonts and translations all change). A plain
 * request and reload instead of an Inertia location visit, so the console stays clean; focus returns to the page.
 */
function switchLocale(locale: string, failed: string): void {
    postForm(updateLocale.url(), { locale })
        .then((response) => {
            if (!response.ok && response.type !== 'opaqueredirect') {
                throw new Error(String(response.status));
            }

            try {
                window.sessionStorage.setItem(FOCUS_PAGE_AFTER_RELOAD, '1');
            } catch {
                // Storage is disabled: focus starts at the top of the page.
            }
            window.location.reload();
        })
        .catch(() => toast.error(failed));
}

type ShellUserMenuProps = {
    trigger: ReactElement;
    onSignOut: () => void;
    side?: 'top' | 'bottom';
};

/** The user menu: organization and role, the ar/en switch (SwitchLocale) and sign out. */
export function ShellUserMenu({
    trigger,
    onSignOut,
    side = 'top',
}: ShellUserMenuProps) {
    const { t } = useTranslation(['shell', 'roles']);
    const { locale } = usePage().props;
    const { user, shell } = useShell();
    const role = user.role === null ? null : t(`roles:${user.role}`);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                render={trigger}
                aria-label={t('user.menu', { name: user.name })}
            />
            <DropdownMenuContent side={side} align="start" className="w-60">
                <DropdownMenuGroup>
                    <DropdownMenuLabel>
                        {t('user.organization')}
                    </DropdownMenuLabel>
                    <p className={detail}>{shell.context.organization}</p>
                </DropdownMenuGroup>
                {role !== null && (
                    <DropdownMenuGroup>
                        <DropdownMenuLabel>{t('user.role')}</DropdownMenuLabel>
                        <p className={detail}>{role}</p>
                    </DropdownMenuGroup>
                )}
                <DropdownMenuSeparator />
                <DropdownMenuGroup>
                    <DropdownMenuLabel>{t('user.language')}</DropdownMenuLabel>
                    <DropdownMenuRadioGroup
                        value={locale}
                        onValueChange={(value: string) =>
                            switchLocale(value, t('user.language_error'))
                        }
                    >
                        {locales.map((item) => (
                            <DropdownMenuRadioItem key={item} value={item}>
                                <span lang={item}>
                                    {t(
                                        item === 'ar'
                                            ? 'user.arabic'
                                            : 'user.english',
                                    )}
                                </span>
                            </DropdownMenuRadioItem>
                        ))}
                    </DropdownMenuRadioGroup>
                </DropdownMenuGroup>
                <DropdownMenuSeparator />
                <DropdownMenuItem variant="destructive" onClick={onSignOut}>
                    {t('user.sign_out')}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
