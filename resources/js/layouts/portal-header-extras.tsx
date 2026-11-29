import { Link, usePage } from '@inertiajs/react';
import { QrCodeIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';

type PortalHeaderExtrasProps = {
    /** Nav item the counter opens (the portal's task list). */
    needsActionItem: string;
    /** Merchant only: the item where the pickup-code handover starts. */
    handoverItem?: string;
};

/**
 * The global header actions (merchant-web.md §2 "Global top bar"): the "تحتاج إجراء · N" counter linking to the task
 * list and, for merchants, the primary «سلّم برمز الاستلام». Hidden when the user cannot open their target page.
 */
export function PortalHeaderExtras({
    needsActionItem,
    handoverItem,
}: PortalHeaderExtrasProps) {
    const { t, i18n } = useTranslation('shell');
    const { shell, shell_counts: counts } = usePage().props;
    const items =
        shell?.navigation.groups.flatMap((group) => group.items) ?? [];
    const needsAction = items.find((item) => item.key === needsActionItem);
    const handover = items.find((item) => item.key === handoverItem);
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
            {handover !== undefined && (
                <Link href={handover.href} className={buttonVariants()}>
                    <Icon icon={QrCodeIcon} />
                    {t('handover')}
                </Link>
            )}
        </>
    );
}
