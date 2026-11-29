import { Link } from '@inertiajs/react';
import { PlusSignIcon } from '@hugeicons/core-free-icons';
import { useId, useRef } from 'react';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { Kbd } from '@/components/ui/kbd';
import { useRovingFocus } from '@/hooks/use-roving-focus';
import { cn } from '@/lib/utils';
import type { ShellNavGroup } from '@/types';

import { useShell } from './shell-context';
import { ShellCreateMenu } from './shell-create-menu';
import { ShellTreeHeader } from './shell-tree-header';
import { ShellTreeItem } from './shell-tree-item';
import { ShellUserRow } from './shell-user-row';

const toneDots = {
    warning: 'bg-warning',
    danger: 'bg-destructive',
    info: 'bg-info',
} as const;

const groupLabel = 'ps-2.5 pt-3 pb-1 text-xs font-medium text-muted-foreground';

type ShellTreePanelProps = {
    group: ShellNavGroup;
    onNavigate?: () => void;
    /** The inline-start arrow: move focus back to the rail. */
    onExitToRail?: () => void;
    className?: string;
};

/**
 * The tree panel of Sidebar · Tree (232 wide, px12, py16, gap4): header and context, «الصفحات» with the group's pages,
 * «اختصارات» with tone dots, the dashed «إنشاء جديد» (N) and the user row at the bottom. Pages and shortcuts are each
 * one Tab stop (↑/↓, Home/End, Enter or Space opens; the inline-start arrow returns to the rail).
 */
export function ShellTreePanel({
    group,
    onNavigate,
    onExitToRail,
    className,
}: ShellTreePanelProps) {
    const { t } = useTranslation('shell');
    const { portal, shell, counts } = useShell();
    const shortcuts = shell.navigation.shortcuts;
    const id = useId();
    const pagesRef = useRef<HTMLElement>(null);
    const shortcutsRef = useRef<HTMLElement>(null);
    const pagesRoving = useRovingFocus(pagesRef, {
        onInlineStart: onExitToRail,
    });
    const shortcutsRoving = useRovingFocus(shortcutsRef, {
        onInlineStart: onExitToRail,
    });
    const shortcutLabel = (key: string) =>
        key === 'bank_link_late' && counts?.late_bank
            ? t('shortcut.admin.bank_link_late_named', {
                  bank: counts.late_bank,
              })
            : t(`shortcut.${portal}.${key}`);

    return (
        <div
            className={cn(
                'flex min-h-0 w-58 flex-col gap-1 overflow-y-auto px-3 py-4',
                className,
            )}
        >
            <ShellTreeHeader group={group.key} />
            <nav
                ref={pagesRef}
                {...pagesRoving}
                aria-labelledby={`${id}-pages`}
                data-shell-tree=""
                className="flex flex-col"
            >
                <p id={`${id}-pages`} className={groupLabel}>
                    {t('pages')}
                </p>
                <div className="flex flex-col gap-0.5">
                    {group.items.map((item) => (
                        <ShellTreeItem
                            key={item.key}
                            item={item}
                            onNavigate={onNavigate}
                        />
                    ))}
                </div>
            </nav>
            {shortcuts.length > 0 && (
                <nav
                    ref={shortcutsRef}
                    {...shortcutsRoving}
                    aria-labelledby={`${id}-shortcuts`}
                >
                    <p id={`${id}-shortcuts`} className={groupLabel}>
                        {t('shortcuts')}
                    </p>
                    {shortcuts.map((shortcut) => (
                        <Link
                            key={shortcut.key}
                            href={shortcut.href}
                            onClick={onNavigate}
                            data-roving-item=""
                            className="flex h-8 items-center gap-2.5 rounded-md ps-3 pe-2.5 text-xs font-medium text-foreground-secondary outline-none hover:bg-nav-hover focus-visible:shadow-focus"
                        >
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'size-2 shrink-0 rounded-full',
                                    toneDots[shortcut.tone],
                                )}
                            />
                            <span className="truncate">
                                {shortcutLabel(shortcut.key)}
                            </span>
                        </Link>
                    ))}
                </nav>
            )}
            <div className="flex-1" />
            <ShellCreateMenu
                opensOnKey
                trigger={
                    <button
                        type="button"
                        aria-keyshortcuts="N"
                        className="flex h-10 shrink-0 items-center gap-2 rounded-[10px] border border-dashed border-border-strong px-2.5 text-xs font-bold text-brand-subtle-foreground outline-none hover:bg-nav-hover focus-visible:shadow-focus"
                    >
                        <Icon
                            icon={PlusSignIcon}
                            size="sm"
                            className="text-icon-brand"
                        />
                        <span className="flex-1 text-start">
                            {t('create_new')}
                        </span>
                        <Kbd className="h-auto rounded-sm border-0 bg-shell-field px-1.5 py-px text-2xs font-bold text-muted-foreground">
                            {'N'}
                        </Kbd>
                    </button>
                }
            />
            <ShellUserRow />
        </div>
    );
}
