import { router } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { toast } from '@/components/ui/sonner';
import { cn } from '@/lib/utils';

import { ShellProvider, type ShellData } from './shell-context';
import { ShellSearch } from './shell-search';
import { ShellSidebar } from './shell-sidebar';
import { ShellTopBar } from './shell-top-bar';

type AppShellProps = Omit<
    ShellData,
    'openSearch' | 'requestSignOut' | 'createNew' | 'createRequest'
> & {
    children: ReactNode;
    className?: string;
};

/** Typing in a field, or a key with a modifier, is never a shortcut. */
function isPlainKey(event: KeyboardEvent): boolean {
    const target = event.target;
    const editing =
        target instanceof HTMLElement &&
        (target.isContentEditable ||
            ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName));

    return !editing && !event.metaKey && !event.ctrlKey && !event.altKey;
}

/**
 * Web · App Shell (566:1935) with the portals' Sidebar · Tree: Shell/Bg with the ambient brand glow; ≥1280 the full
 * 296 px sidebar, 1024–1279 the 64 px rail, below 1024 the 64 px top bar and a drawer. The panel card sits 16 px from
 * the edges (radius 20, Shell/Card-Border, Shell/Shadow). Breakpoints are container queries on the shell itself.
 * Keys: ⌘K / Ctrl+K opens the search; N opens «إنشاء جديد» (outside fields and open dialogs): the portal's create
 * menu when it has one.
 */
export function AppShell({ children, className, ...data }: AppShellProps) {
    const { t } = useTranslation('shell');
    const [searchOpen, setSearchOpen] = useState(false);
    const [signOutOpen, setSignOutOpen] = useState(false);
    const [signingOut, setSigningOut] = useState(false);
    const [createRequest, setCreateRequest] = useState(0);
    const hasCreateActions = (data.createActions ?? []).length > 0;

    const createNew = () =>
        hasCreateActions
            ? setCreateRequest((request) => request + 1)
            : toast.info(t('create_soon'));

    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            if (
                (event.metaKey || event.ctrlKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                setSearchOpen(true);
            } else if (
                event.key.toLowerCase() === 'n' &&
                isPlainKey(event) &&
                document.querySelector('[role=dialog],[role=alertdialog]') ===
                    null
            ) {
                event.preventDefault();

                if (hasCreateActions) {
                    setCreateRequest((request) => request + 1);
                } else {
                    toast.info(t('create_soon'));
                }
            }
        };
        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [t, hasCreateActions]);

    const value: ShellData = {
        ...data,
        openSearch: () => setSearchOpen(true),
        requestSignOut: () => setSignOutOpen(true),
        createNew,
        createRequest,
    };

    return (
        <ShellProvider value={value}>
            <div
                className={cn(
                    '@container/shell relative isolate min-h-(--shell-h) overflow-x-clip bg-shell text-foreground [--shell-h:100dvh]',
                    className,
                )}
            >
                <a
                    href="#main-content"
                    className="sr-only z-50 rounded-md bg-primary px-4 py-2 text-sm font-bold text-primary-foreground focus:not-sr-only focus:absolute focus:start-4 focus:top-4"
                >
                    {t('skip_to_content')}
                </a>
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -end-35 -top-65 -z-10 h-105 w-175 rounded-full bg-shell-ambient blur-[70px]"
                />
                <ShellTopBar />
                <div className="flex">
                    <aside
                        aria-label={t('sidebar')}
                        className="sticky top-0 hidden h-(--shell-h) shrink-0 @min-[64rem]/shell:block"
                    >
                        <ShellSidebar />
                    </aside>
                    <main
                        id="main-content"
                        tabIndex={-1}
                        className="m-4 mt-2 flex min-h-[calc(var(--shell-h)-5.5rem)] min-w-0 flex-1 flex-col overflow-clip rounded-2xl border border-shell-card-border bg-shell-panel shadow-shell outline-none @min-[64rem]/shell:ms-0 @min-[64rem]/shell:mt-4 @min-[64rem]/shell:min-h-[calc(var(--shell-h)-2rem)]"
                    >
                        {children}
                    </main>
                </div>
                <ShellSearch open={searchOpen} onOpenChange={setSearchOpen} />
                <ConfirmDialog
                    open={signOutOpen}
                    onOpenChange={setSignOutOpen}
                    title={t('sign_out.title')}
                    description={t('sign_out.description')}
                    confirmLabel={t('sign_out.confirm')}
                    cancelLabel={t('sign_out.cancel')}
                    processing={signingOut}
                    onConfirm={() =>
                        router.post(
                            data.logoutUrl,
                            {},
                            {
                                onStart: () => setSigningOut(true),
                                onFinish: () => setSigningOut(false),
                            },
                        )
                    }
                />
            </div>
        </ShellProvider>
    );
}
