import type { TFunction } from 'i18next';

import { formatDate, formatNumber } from '@/lib/format';

import type { DeliveryRow, DriverOption, DriverRef } from './types';

const TIME = { hour: 'numeric', minute: '2-digit' } as const;

/** «طرابلس، الظهرة، قرب جامع الظهرة» → the parts after the city («الظهرة», «قرب جامع الظهرة»). */
function addressParts(address: string | null): string[] {
    const parts = (address ?? '')
        .split(/[،,]/)
        .map((part) => part.trim())
        .filter((part) => part !== '');

    return parts.length > 1 ? parts.slice(1) : parts;
}

/** The delivery area as the board names it («الظهرة»). */
export function deliveryArea(address: string | null): string {
    return addressParts(address)[0] ?? '';
}

/** The address as the panel shows it: «الظهرة · قرب جامع الظهرة». */
export function deliveryAddress(address: string | null): string {
    return addressParts(address).join(' · ');
}

/** The driver's first name for sentences («الطلب في الطريق مع فرج»). */
export function driverFirstName(driver: DriverRef | null | undefined): string {
    return driver?.short_name.split(' ')[0] ?? '';
}

/** A clock time («11:20 ص»). */
export function clockTime(value: string, locale: string): string {
    return formatDate(value, locale, TIME);
}

/**
 * The line under the reference (4158:67057): the first product, then how it leaves the store: «· توصيل الظهرة», «·
 * كاش · جنزور», or «· من الفرع».
 */
export function orderSummary(t: TFunction, row: DeliveryRow): string {
    const product = row.items[0] ?? '';

    if (row.fulfilment === 'pickup' || row.tab === 'in_branch') {
        return t('delivery:table.summary.pickup', { product });
    }

    return t(
        row.payment_type === 'cash'
            ? 'delivery:table.summary.cash'
            : 'delivery:table.summary.delivery',
        { product, area: deliveryArea(row.delivery_address) },
    );
}

/** What an assignable driver carries now (MW-4.1 «تعيين سائق»): «معه طلب واحد الآن», «متاح · سلّم طلبين اليوم». */
export function driverLoad(
    t: TFunction,
    driver: DriverOption,
    locale: string,
): string {
    const [key, count] =
        driver.load_count > 0
            ? ['delivery:assign.load', driver.load_count]
            : ['delivery:assign.free_delivered', driver.delivered_today_count];

    return count === 0
        ? t('delivery:assign.free')
        : t(key, { count, formatted: formatNumber(count, locale) });
}
