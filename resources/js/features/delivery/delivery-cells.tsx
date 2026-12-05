import { useTranslation } from 'react-i18next';

import { Badge, BadgeDot } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

import { clockTime, orderSummary } from './delivery-text';
import type { DeliveryRow, DeliveryTab } from './types';

const tones = {
    in_branch: 'success',
    awaiting_driver: 'warning',
    assigned: 'info',
    with_driver: 'info',
    failed: 'danger',
    awaiting_cash: 'warning',
} as const satisfies Record<DeliveryTab, string>;

/** When each board state started, for the driver column's second line. */
const since = {
    assigned: (row: DeliveryRow) => row.delivery?.assigned_at,
    with_driver: (row: DeliveryRow) => row.delivery?.dispatched_at,
    failed: (row: DeliveryRow) => row.delivery?.failed_at,
    awaiting_cash: (row: DeliveryRow) => row.cash?.collected_at,
} as const;

/** «الطلب» (4158:67057): the reference (a button that opens the panel) over its product and how it leaves the store. */
export function DeliveryOrderCell({
    row,
    onOpen,
}: {
    row: DeliveryRow;
    onOpen: () => void;
}) {
    const { t } = useTranslation('delivery');

    return (
        <span className="flex max-w-full min-w-0 flex-col items-start gap-0.5">
            <button
                type="button"
                onClick={onOpen}
                data-order-trigger={row.public_id}
                aria-label={t('table.open', { reference: row.reference })}
                className="rounded-xs font-medium text-foreground outline-none hover:underline focus-visible:shadow-focus"
            >
                <bdi>{row.reference}</bdi>
            </button>
            <span className="max-w-full truncate text-xs text-muted-foreground">
                {orderSummary(t, row)}
            </span>
        </span>
    );
}

/** «السائق» (4158:67054): who has it and since when, «لم يُعيَّن» in Warning, or «استلام من الفرع». */
export function DeliveryDriverCell({ row }: { row: DeliveryRow }) {
    const { t, i18n } = useTranslation('delivery');
    const tab = row.tab ?? 'awaiting_cash';
    const waiting = tab === 'awaiting_driver';
    const atBranch = tab === 'in_branch';
    const time = waiting || atBranch ? null : since[tab](row);
    const name = waiting
        ? t('table.driver.none')
        : atBranch
          ? t('table.driver.pickup')
          : (row.delivery?.driver?.short_name ?? '');
    const line = waiting
        ? t('table.driver.pick')
        : atBranch
          ? t(
                row.delivery?.status === 'returned'
                    ? 'table.driver.returned'
                    : 'table.driver.with_code',
            )
          : t(`table.driver.${tab}`, {
                time:
                    time === null || time === undefined
                        ? ''
                        : clockTime(time, i18n.language),
            });

    return (
        <span className="flex max-w-full min-w-0 flex-col items-start gap-0.5">
            <span
                title={name}
                className={cn(
                    'max-w-full truncate font-medium text-foreground',
                    waiting && 'text-warning-subtle-foreground',
                )}
            >
                {name}
            </span>
            <span
                title={line}
                className="max-w-full truncate text-xs text-muted-foreground"
            >
                {line}
            </span>
        </span>
    );
}

/** «الحالة» (4158:67053): the board state as a dotted badge. */
export function DeliveryStateBadge({ tab }: { tab: DeliveryTab | null }) {
    const { t } = useTranslation('delivery');

    if (tab === null) {
        return null;
    }

    return (
        <Badge tone={tones[tab]}>
            <BadgeDot />
            {t(`state.${tab}`)}
        </Badge>
    );
}
