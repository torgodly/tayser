import { useTranslation } from 'react-i18next';

import { Badge, BadgeDot } from '@/components/ui/badge';
import { formatDate, formatNumber } from '@/lib/format';

import type { DriverRow } from './types';

/** «السائق» (4158:67962): the name (a button that opens the panel) over «092 ••• 6610 · سيارة صغيرة». */
export function DriverNameCell({
    driver,
    onOpen,
}: {
    driver: DriverRow;
    onOpen: () => void;
}) {
    const { t } = useTranslation('drivers');

    return (
        <span className="flex max-w-full min-w-0 flex-col items-start gap-0.5">
            <button
                type="button"
                onClick={onOpen}
                data-driver-trigger={driver.public_id}
                aria-label={t('table.open', { name: driver.short_name })}
                className="rounded-xs font-medium text-foreground outline-none hover:underline focus-visible:shadow-focus"
            >
                {driver.short_name}
            </button>
            <span className="max-w-full truncate text-xs text-muted-foreground">
                <bdi dir="ltr">{driver.phone_masked}</bdi>
                {driver.vehicle === null ? '' : ` · ${driver.vehicle}`}
            </span>
        </span>
    );
}

/**
 * «اليوم»: what they carry now over what they delivered today («1 مع السائق» / «3 سلّمت اليوم»), «لا طلبات اليوم», or
 * for a suspended driver since when and by whom («موقوف · 10 نوفمبر» / «أوقفه: هدى القماطي»).
 */
export function DriverTodayCell({ driver }: { driver: DriverRow }) {
    const { t, i18n } = useTranslation('drivers');
    const number = (value: number) => formatNumber(value, i18n.language);

    if (driver.status === 'suspended') {
        return (
            <span className="flex max-w-full min-w-0 flex-col items-start gap-0.5">
                <span className="max-w-full truncate font-medium">
                    {t('table.today.suspended', {
                        date:
                            driver.suspended_at === null
                                ? ''
                                : formatDate(
                                      driver.suspended_at,
                                      i18n.language,
                                      {
                                          day: 'numeric',
                                          month: 'long',
                                      },
                                  ),
                    })}
                </span>
                {driver.suspended_by !== null && (
                    <span className="max-w-full truncate text-xs text-muted-foreground">
                        {t('table.today.by', { name: driver.suspended_by })}
                    </span>
                )}
            </span>
        );
    }

    if (driver.load_count === 0 && driver.delivered_today_count === 0) {
        return (
            <span className="max-w-full truncate font-medium">
                {t('table.today.none')}
            </span>
        );
    }

    return (
        <span className="flex max-w-full min-w-0 flex-col items-start gap-0.5">
            <span className="max-w-full truncate font-medium">
                {t('table.today.with', { count: number(driver.load_count) })}
            </span>
            <span className="max-w-full truncate text-xs text-muted-foreground">
                {t('table.today.delivered', {
                    count: number(driver.delivered_today_count),
                })}
            </span>
        </span>
    );
}

/** «الحالة»: «نشط» in Success, «موقوف» in Neutral, dotted. */
export function DriverStatusBadge({ status }: { status: DriverRow['status'] }) {
    const { t } = useTranslation('drivers');

    return (
        <Badge tone={status === 'active' ? 'success' : 'neutral'}>
            <BadgeDot />
            {t(`status.${status}`)}
        </Badge>
    );
}
