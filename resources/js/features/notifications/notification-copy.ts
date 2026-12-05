import type { TFunction } from 'i18next';

import type { NotificationType } from '@/components/notification-card';
import { formatDate, formatMoney } from '@/lib/format';

/** One notification as the server presents it (NotificationPresenter): a kind and allow-listed display fields. */
export type NotificationItem = {
    id: string;
    kind: string;
    params: Record<string, string | number>;
    target: string | null;
    open_url: string | null;
    read: boolean;
    created_at: string;
};

const success = new Set([
    'orders.sale_confirmed',
    'orders.customer_continued',
    'limit_increase.approved',
    'limit_increase.partially_approved',
    'billing.payment_recorded',
    'billing.installment_selling_restored',
    'billing.auto_debit_enabled',
    'onboarding.account_change_confirmed',
    'onboarding.merchant_reinstated',
    'collections.transfer_received',
    'catalog.product_unhidden',
    'catalog.bundle_resumed',
    'catalog.import_finished',
]);
const warning = new Set([
    'orders.deadline_near',
    'orders.order_on_hold',
    'orders.sale_expired',
    'fulfilment.choice_lapsed',
    'fulfilment.pickup_window_lapsed',
    'replacements.escalated',
    'replacements.disputed',
    'billing.invoice_reminder',
    'billing.suspension_suggested',
    'limit_increase.bank_overdue',
    'limit_increase.expired',
    'collections.batch_awaiting_results',
    'collections.transfer_paused',
    'security.new_device_sign_in',
    'activation.overdue',
]);
const danger = new Set([
    'orders.auto_rejected',
    'orders.customer_cancelled',
    'orders.sale_rejected',
    'fulfilment.cash_discrepancy',
    'fulfilment.driver_sms_failed',
    'billing.payment_not_found',
    'billing.installment_selling_suspended',
    'billing.auto_debit_failed',
    'onboarding.merchant_suspended',
    'onboarding.account_change_rejected',
    'limit_increase.rejected',
    'limit_increase.customer_declined',
    'collections.deductions_failed',
    'collections.integration_down',
    'security.account_locked',
    'catalog.product_hidden',
    'catalog.bundle_auto_stopped',
]);

/** The tone of a notification kind (Notification Card type); new orders and messages are Brand. */
export function notificationType(kind: string): NotificationType {
    if (success.has(kind)) {
        return 'success';
    }

    if (warning.has(kind)) {
        return 'warning';
    }

    if (danger.has(kind)) {
        return 'danger';
    }

    return kind === 'orders.new_order' ? 'message' : 'info';
}

/**
 * «طلب جديد من سالم و.»: the kind's sentence with the customer filled in (in agreement with their gender: «ألغت رحاب
 * طلبها»), or the general fallback.
 */
export function notificationTitle(
    t: TFunction,
    item: NotificationItem,
): string {
    const customer = item.params.customer ?? item.params.customer_name ?? '';
    const gender = item.params.customer_gender;

    return t([`kinds.${item.kind}`, 'kinds.general.general'], {
        customer,
        context: typeof gender === 'string' ? gender : undefined,
    });
}

/**
 * «اقبله خلال 24 ساعة · منذ 5 دقائق · TS-10482»: the kind's hint when it has one, an amount, when it arrived and the
 * reference; every row has a detail line. Pass `t` for the hint and the relative time (the bell and the page do).
 */
export function notificationDetails(
    item: NotificationItem,
    locale: string,
    withTime = true,
    t?: TFunction,
    now: number = Date.now(),
): string {
    const amount =
        item.params.amount ??
        item.params.difference_amount ??
        item.params.increase_amount;
    const hint = t?.(`hints.${item.kind}`, { defaultValue: '' }) ?? '';
    const parts = [
        hint === '' ? null : hint,
        typeof amount === 'number' ? formatMoney(amount, locale) : null,
        withTime ? notificationTime(item, locale, t, now) : null,
        typeof item.params.reference === 'string'
            ? item.params.reference
            : null,
    ];

    // Each part is isolated (FSI … PDI) so references, amounts and times keep their own direction in Arabic.
    return parts
        .filter((part) => part !== null)
        .map((part) => `\u2068${part}\u2069`)
        .join(' · ');
}

/** Groups notifications by local day, newest first: «اليوم», «أمس», then the date. */
export function groupByDay(
    items: NotificationItem[],
    t: TFunction,
    locale: string,
    now: Date = new Date(),
): { label: string; items: NotificationItem[] }[] {
    const dayKey = (date: Date) => date.toLocaleDateString('en-CA');
    const today = dayKey(now);
    const yesterday = dayKey(new Date(now.getTime() - 86_400_000));
    const groups = new Map<string, NotificationItem[]>();

    for (const item of items) {
        const key = dayKey(new Date(item.created_at));
        groups.set(key, [...(groups.get(key) ?? []), item]);
    }

    return [...groups.entries()].map(([key, dayItems]) => ({
        label:
            key === today
                ? t('days.today')
                : key === yesterday
                  ? t('days.yesterday')
                  : formatDate(dayItems[0]?.created_at ?? key, locale, {
                        dateStyle: 'long',
                    }),
        items: dayItems,
    }));
}

const HOUR_MS = 3_600_000;

/** When the notification arrived: «منذ 5 دقائق» within the hour (with `t`), else the clock time «11:20». */
export function notificationTime(
    item: NotificationItem,
    locale: string,
    t?: TFunction,
    now: number = Date.now(),
): string {
    const elapsed = now - new Date(item.created_at).getTime();

    if (t !== undefined && elapsed >= 0 && elapsed < HOUR_MS) {
        const minutes = Math.floor(elapsed / 60_000);

        return minutes === 0
            ? t('ago.now')
            : t('ago.minutes', { count: minutes });
    }

    return formatDate(item.created_at, locale, { timeStyle: 'short' });
}
