import type { TFunction } from 'i18next';

import { formatNumber } from '@/lib/format';

import type { OrderResult } from './types';

type BulkResult = Extract<OrderResult, { kind: 'bulk_accepted' }>;

/**
 * The toast after «قبول المحدد» (MW-3.0 bulk bar): «قُبل طلبان» when every order went through (success); otherwise a
 * warning, never a success check: «قُبل طلب واحد، وطلب واحد لم يُقبل» with each order that did not go through named and
 * why («TS-10003 معلّق: المصرف لا يستجيب»).
 */
export function bulkResultToast(
    t: TFunction,
    result: BulkResult,
    locale: string,
): { tone: 'success' | 'warning'; title: string; description?: string } {
    const count = (key: string, value: number) =>
        t(`orders:bulk_result.${key}`, {
            count: value,
            formatted: formatNumber(value, locale),
        });
    const accepted = count('accepted', result.accepted.length);
    const missed = result.held.length + result.refused.length;

    if (missed === 0) {
        return { tone: 'success', title: accepted };
    }

    return {
        tone: 'warning',
        title:
            result.accepted.length === 0
                ? t('orders:bulk_result.none')
                : t('orders:bulk_result.mixed', {
                      accepted,
                      rest: count('rest', missed),
                  }),
        description: [
            ...result.held.map((held) =>
                t('orders:bulk_result.held', {
                    reference: held.reference,
                    reason: t(`orders:hold_reasons.${held.reason}`),
                }),
            ),
            ...result.refused.map((reference) =>
                t('orders:bulk_result.refused', { reference }),
            ),
        ].join(' · '),
    };
}
