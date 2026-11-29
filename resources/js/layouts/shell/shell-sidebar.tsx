import { useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { rovingStop } from '@/hooks/use-roving-focus';
import { cn } from '@/lib/utils';

import { useShell } from './shell-context';
import { ShellRail } from './shell-rail';
import { ShellTreePanel } from './shell-tree-panel';

type ShellSidebarProps = {
    /** In the ≤1023 drawer the tree is always shown; on the page it hides below 1280 (rail only). */
    inDrawer?: boolean;
    onNavigate?: () => void;
};

/**
 * Sidebar · Tree (2174:2906): the tree panel and the icon rail at the inline start (296 wide). The open group is the one
 * holding the current page (Changelog v2.1); a rail button switches the tree to another group. Between 1024 and 1279
 * only the rail shows and a rail button opens that group's tree as a drawer next to it.
 */
export function ShellSidebar({
    inDrawer = false,
    onNavigate,
}: ShellSidebarProps) {
    const { t } = useTranslation('shell');
    const { shell } = useShell();
    const { groups, current } = shell.navigation;
    const fallback = current.group ?? groups[0]?.key ?? null;
    const [selected, setSelected] = useState(fallback);
    const [shownFor, setShownFor] = useState(current.group);
    const [flyoutOpen, setFlyoutOpen] = useState(false);
    const treeRef = useRef<HTMLDivElement>(null);
    const railRef = useRef<HTMLDivElement>(null);

    if (shownFor !== current.group) {
        // A visit changed the current page: reopen the group that holds it.
        setShownFor(current.group);
        setSelected(fallback);
    }

    const group = groups.find((item) => item.key === selected) ?? groups[0];

    const select = (key: string) => {
        setSelected(key);

        if (!inDrawer && treeRef.current?.offsetParent === null) {
            setFlyoutOpen(true);
        }
    };

    const close = () => {
        setFlyoutOpen(false);
        onNavigate?.();
    };

    const enterTree = () => {
        const tree = treeRef.current;

        if (tree !== null && tree.offsetParent !== null) {
            rovingStop(tree.querySelector('[data-shell-tree]'))?.focus();
        } else if (selected !== null) {
            select(selected);
        }
    };

    const exitToRail = () => {
        setFlyoutOpen(false);
        rovingStop(railRef.current?.querySelector('nav') ?? null)?.focus();
    };

    return (
        <div className="flex h-full bg-shell">
            <div ref={railRef} className="contents">
                <ShellRail
                    selected={selected}
                    onSelect={select}
                    onEnterTree={enterTree}
                />
            </div>
            {group !== undefined && (
                <div
                    ref={treeRef}
                    className={cn(
                        'flex min-h-0',
                        !inDrawer && 'hidden @min-[80rem]/shell:flex',
                    )}
                >
                    <ShellTreePanel
                        group={group}
                        onNavigate={onNavigate}
                        onExitToRail={exitToRail}
                    />
                </div>
            )}
            {!inDrawer && group !== undefined && (
                <Sheet open={flyoutOpen} onOpenChange={setFlyoutOpen}>
                    <SheetContent
                        side="inline-start"
                        showCloseButton={false}
                        className="w-58 max-w-58 bg-shell data-[side=inline-start]:start-16"
                    >
                        <SheetTitle className="sr-only">
                            {t('sidebar')}
                        </SheetTitle>
                        <ShellTreePanel
                            group={group}
                            onNavigate={close}
                            onExitToRail={exitToRail}
                            className="h-full"
                        />
                    </SheetContent>
                </Sheet>
            )}
        </div>
    );
}
