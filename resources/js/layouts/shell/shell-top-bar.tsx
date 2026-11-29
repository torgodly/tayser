import { Link } from '@inertiajs/react';
import {
    BubbleChatIcon,
    Menu01Icon,
    PlusSignIcon,
    Search01Icon,
} from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { BrandLogo } from '@/components/brand-logo';
import { Icon } from '@/components/ui/icon';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { initialsOf } from '@/lib/person-name';

import { useShell } from './shell-context';
import { ShellCreateMenu } from './shell-create-menu';
import { ShellNotifications } from './shell-notifications';
import { ShellSidebar } from './shell-sidebar';
import { useSearchKeys } from './shell-tree-header';
import { ShellUserMenu } from './shell-user-menu';

const chatKeys = ['conversations', 'tickets'];

/** 40 × 40 top bar buttons (search radius 12; bell and chat circles); 20 px icons. */
const barButton =
    'relative flex size-10 shrink-0 items-center justify-center rounded-lg text-icon outline-none hover:bg-nav-hover focus-visible:shadow-focus';

const barDot =
    'absolute end-2.5 top-2.5 size-2 rounded-full bg-destructive ring-2 ring-shell-panel';

/**
 * Top Bar · Shell (516:35774) below 1024: 64 high, px16, py12, gap6, Shell/Panel with a Card-Border bottom line. The
 * menu (Shell/Field, radius 12) opens the full sidebar as a drawer from the inline start; then the logo, a spacer,
 * the portal's create menu (merchants: sale and handover), search, conversations, the bell and the 36 px avatar (user menu).
 */
export function ShellTopBar() {
    const { t } = useTranslation('shell');
    const { shell, user, openSearch, requestSignOut, createActions } =
        useShell();
    const [open, setOpen] = useState(false);
    const searchKeys = useSearchKeys();
    const chat = shell.navigation.groups
        .flatMap((group) => group.items)
        .find((item) => chatKeys.includes(item.key));

    return (
        <header className="sticky top-0 z-30 flex h-16 items-center gap-1.5 border-b border-shell-card-border bg-shell-panel px-4 py-3 @min-[64rem]/shell:hidden">
            <Sheet open={open} onOpenChange={setOpen}>
                <button
                    type="button"
                    onClick={() => setOpen(true)}
                    aria-label={t('open_menu')}
                    aria-expanded={open}
                    className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-shell-field text-icon outline-none focus-visible:shadow-focus"
                >
                    <Icon icon={Menu01Icon} size="md" />
                </button>
                <SheetContent
                    side="inline-start"
                    showCloseButton={false}
                    className="w-74 max-w-[calc(100%-3rem)] bg-shell"
                >
                    <SheetTitle className="sr-only">{t('sidebar')}</SheetTitle>
                    <ShellSidebar inDrawer onNavigate={() => setOpen(false)} />
                </SheetContent>
            </Sheet>
            <BrandLogo label={t('home')} />
            <span className="flex-1" />
            {createActions !== undefined && createActions.length > 0 && (
                <ShellCreateMenu
                    trigger={
                        <button
                            type="button"
                            aria-label={t('create')}
                            className={barButton}
                        >
                            <Icon icon={PlusSignIcon} size="md" />
                        </button>
                    }
                />
            )}
            <button
                type="button"
                onClick={openSearch}
                aria-label={t('search.open', { keys: searchKeys })}
                className={barButton}
            >
                <Icon icon={Search01Icon} size="md" />
            </button>
            {chat !== undefined && (
                <Link
                    href={chat.href}
                    aria-label={t('chat')}
                    className={`${barButton} rounded-full`}
                >
                    <Icon icon={BubbleChatIcon} size="md" />
                </Link>
            )}
            <ShellNotifications
                side="bottom"
                className={`${barButton} rounded-full`}
                dotClassName={barDot}
            />
            <ShellUserMenu
                side="bottom"
                onSignOut={requestSignOut}
                trigger={
                    <button
                        type="button"
                        className="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-subtle text-xs font-bold text-brand-subtle-foreground outline-none focus-visible:shadow-focus"
                    >
                        <span aria-hidden="true">{initialsOf(user.name)}</span>
                    </button>
                }
            />
        </header>
    );
}
