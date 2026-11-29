import { createContext, use, type ReactNode } from 'react';

import type { IconProps } from '@/components/ui/icon';
import type { PortalKey, Shell, ShellCounts, User } from '@/types';

/** One entry of the «إنشاء جديد» menu (the «+», the dashed button and the N key). */
export type ShellCreateAction = {
    key: string;
    label: string;
    icon: IconProps['icon'];
    onSelect: () => void;
};

/** Portal additions to the shell: the create menu, the context card as a switcher, and the current page's help. */
export type ShellExtras = {
    createActions?: ShellCreateAction[];
    /** The context card opens a switcher (the owner's «اختر الفرع», MW-1.0 4132:43466); `line` replaces its second line. */
    contextSwitch?: { line: string; label: string; onOpen: () => void } | null;
    /** «شرح الصفحة» of the current page: the rail's «؟» opens it instead of the help tree. */
    pageHelp?: (() => void) | null;
};

/** Everything the shell parts read: the portal, its server-built navigation, counters and the signed-in user. */
export type ShellData = ShellExtras & {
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
    /** «إنشاء جديد» without create actions (the tree's dashed button, the header «+» and the N key). */
    createNew: () => void;
    /** The N key's request to open the create menu; the tree's dashed button opens when it changes. */
    createRequest: number;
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
