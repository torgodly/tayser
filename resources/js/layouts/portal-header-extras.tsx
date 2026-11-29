import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { buttonVariants } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';

type PortalHeaderExtrasProps = {
    /** Nav item the counter opens (the portal's task list). */
    needsActionItem: string;
    /** Merchant only: the nav item whose permission the handover needs, and the handover window's trigger. */
    handoverItem?: string;
    handover?: ReactNode;
};

/**
 * The global header actions (merchant-web.md §2 "Global top bar"): the "تحتاج إجراء · N" counter linking to the task
 * list and, for merchants, the primary «سلّم برمز الاستلام» window (MW-1.4). Hidden when the user cannot open their target page.
 */
export function PortalHeaderExtras({
    needsActionItem,
    handoverItem,
    handover = null,
}: PortalHeaderExtrasProps) {
    const { t, i18n } = useTranslation('shell');
    const { shell, shell_counts: counts } = usePage().props;
    const items =
        shell?.navigation.groups.flatMap((group) => group.items) ?? [];
    const needsAction = items.find((item) => item.key === needsActionItem);
    const canHandOver = items.some((item) => item.key === handoverItem);
    const count = counts?.needs_action;

    return (
        <>
            {needsAction !== undefined && (
                <Link
                    href={needsAction.href}
                    className={buttonVariants({ variant: 'tinted' })}
                >
                    {count === undefined || count === null || count === 0
                        ? t('needs_action')
                        : t('needs_action_count', {
                              count: formatNumber(count, i18n.language),
                          })}
                </Link>
            )}
            {canHandOver && handover}
        </>
    );
}
