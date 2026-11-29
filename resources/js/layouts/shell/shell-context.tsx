import { createContext, use, type ReactNode } from 'react';

import type { PortalKey, Shell, ShellCounts, User } from '@/types';

/** Everything the shell parts read: the portal, its server-built navigation, counters and the signed-in user. */
export type ShellData = {
    portal: PortalKey;
    shell: Shell;
    counts: ShellCounts | null;
    user: User;
    homeUrl: string;
    logoutUrl: string;
    /** Opens the "انتقل إلى…" command search (also ⌘K / Ctrl+K). */
    openSearch: () => void;
    /** Opens the sign-out confirmation. */
    requestSignOut: () => void;
    /** «إنشاء جديد» (the tree's dashed button, the header «+» and the N key). */
    createNew: () => void;
};

const ShellContext = createContext<ShellData | null>(null);

/** Provides the shell data to the sidebar, top bar and menus of one AppShell. */
export function ShellProvider({
    value,
    children,
}: {
    value: ShellData;
    children: ReactNode;
}) {
    return <ShellContext value={value}>{children}</ShellContext>;
}

/** The shell data of the nearest AppShell. */
export function useShell(): ShellData {
    const value = use(ShellContext);

    if (value === null) {
        throw new Error('useShell() must be used inside an AppShell.');
    }

    return value;
}
