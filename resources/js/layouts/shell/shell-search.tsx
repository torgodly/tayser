import { router } from '@inertiajs/react';
import { Search01Icon } from '@hugeicons/core-free-icons';
import { useId, useState, type KeyboardEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

import { useShell } from './shell-context';
import { itemIcon } from './shell-icons';

type ShellSearchProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * "ابحث أو انتقل إلى صفحة…" (⌘K): a combobox over the pages the user may open; ↑/↓ move, Enter opens, Escape closes.
 * Record search (orders, customers) joins this list when those pages ship their search endpoints.
 */
export function ShellSearch({ open, onOpenChange }: ShellSearchProps) {
    const { t } = useTranslation('shell');
    const { portal, shell } = useShell();
    const listId = useId();
    const [query, setQuery] = useState('');
    const [active, setActive] = useState(0);
    const pages = shell.navigation.groups
        .flatMap((group) => group.items)
        .filter(
            (item, index, all) =>
                all.findIndex((other) => other.href === item.href) === index,
        )
        .map((item) => ({ ...item, label: t(`items.${portal}.${item.key}`) }));
    const results = pages.filter((page) => page.label.includes(query.trim()));
    const activeIndex = Math.min(active, Math.max(results.length - 1, 0));

    const go = (href: string) => {
        onOpenChange(false);
        router.visit(href);
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            setActive(
                (activeIndex + step + results.length) %
                    Math.max(results.length, 1),
            );
        } else if (
            event.key === 'Enter' &&
            results[activeIndex] !== undefined
        ) {
            event.preventDefault();
            go(results[activeIndex].href);
        }
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                onOpenChange(next);
                setQuery('');
                setActive(0);
            }}
        >
            <DialogContent
                showCloseButton={false}
                className="top-24 max-w-140 translate-y-0"
            >
                <DialogTitle className="sr-only">
                    {t('search.label')}
                </DialogTitle>
                <div className="flex items-center gap-2 border-b border-border-subtle px-4">
                    <Icon
                        icon={Search01Icon}
                        size="md"
                        className="text-icon-secondary"
                    />
                    <input
                        role="combobox"
                        aria-expanded
                        aria-controls={listId}
                        aria-activedescendant={
                            results.length > 0
                                ? `${listId}-${activeIndex}`
                                : undefined
                        }
                        aria-label={t('search.label')}
                        value={query}
                        onChange={(event) => {
                            setQuery(event.currentTarget.value);
                            setActive(0);
                        }}
                        onKeyDown={onKeyDown}
                        placeholder={t(`search.placeholder.${portal}`)}
                        className="h-14 flex-1 bg-transparent text-base text-foreground outline-none placeholder:text-placeholder"
                    />
                </div>
                <ul
                    id={listId}
                    role="listbox"
                    aria-label={t('search.results')}
                    className="flex max-h-80 flex-col gap-0.5 overflow-y-auto p-2"
                >
                    {results.map((page, index) => (
                        <li
                            key={page.key}
                            id={`${listId}-${index}`}
                            role="option"
                            aria-selected={index === activeIndex}
                            onPointerMove={() => setActive(index)}
                            onClick={() => go(page.href)}
                            className={cn(
                                'flex h-10 cursor-pointer items-center gap-2 rounded-[10px] px-2.5 text-sm font-medium text-foreground',
                                index === activeIndex && 'bg-nav-hover',
                            )}
                        >
                            <Icon
                                icon={itemIcon(portal, page.key)}
                                size="md"
                                className="text-icon-secondary"
                            />
                            {page.label}
                        </li>
                    ))}
                </ul>
                {results.length === 0 && (
                    <p className="px-4 pb-4 text-sm text-muted-foreground">
                        {t('search.empty')}
                    </p>
                )}
            </DialogContent>
        </Dialog>
    );
}
