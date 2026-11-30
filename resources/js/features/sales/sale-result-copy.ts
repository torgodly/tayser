import type { TFunction } from 'i18next';

import type { SummaryEntry } from '@/components/summary-list';
import { onlyLatinDigits } from '@/lib/digits';

import { customerName, saleSummary } from './sale-summary';
import type { SaleDetails } from './types';

export type SaleResultKind =
    | 'not_registered'
    | 'refused'
    | 'expired'
    | 'rejected'
    | 'bank';

type Copy = {
    title: string;
    heading?: string;
    description: string;
    primary: string;
    secondary: string;
};

/** «0915552210» → «091 555 2210», as the seller typed it (4132:40167 shows the number in full). */
function spaced(phone: string): string {
    const digits = onlyLatinDigits(phone).replace(/\D/g, '');

    // Isolated left to right (LRI … PDI), so the groups keep their order inside the Arabic sentence.
    return `\u2066${digits.length === 10 ? `${digits.slice(0, 3)} ${digits.slice(3, 6)} ${digits.slice(6)}` : phone}\u2069`;
}

/**
 * The words of each outcome window (MW-1.2): title, heading, description and the two actions; the number the seller
 * typed (full, they just entered it) or else the masked one.
 */
export function saleResultCopy(
    t: TFunction,
    sale: SaleDetails,
    kind: SaleResultKind,
    phone: string | null,
): Copy {
    const name = sale.customer?.first_name ?? customerName(t, sale);
    const context = sale.customer?.gender ?? undefined;

    switch (kind) {
        case 'not_registered':
            return {
                title: t('not_registered.title'),
                heading: t('not_registered.heading'),
                description: t('not_registered.description', {
                    phone:
                        phone === null
                            ? (sale.customer?.phone ?? '')
                            : spaced(phone),
                }),
                primary: t('not_registered.resend'),
                secondary: t('not_registered.other_number'),
            };
        case 'refused':
            return {
                title: t('refused.title'),
                description: t(
                    sale.outcome === 'customer_rejected'
                        ? 'refused.customer_rejected'
                        : 'refused.customer_blocked',
                ),
                primary: t('not_registered.other_number'),
                secondary: t('new_sale'),
            };
        case 'expired':
            return {
                title: t('expired.title'),
                heading: t('expired.heading'),
                description: t('expired.description', { name, context }),
                primary: t('expired.resend'),
                secondary: t('new_sale'),
            };
        case 'rejected':
            return {
                title: t('rejected.title'),
                heading: t('rejected.heading', { name, context }),
                description: t('rejected.description', { context }),
                primary: t('rejected.edit_cart'),
                secondary: t('new_sale'),
            };
        case 'bank':
            return {
                title: t('bank.title'),
                heading: t('bank.heading'),
                description: t('bank.description'),
                primary: t('bank.retry'),
                secondary: t('bank.back'),
            };
    }
}

/** The rows under an expired or declined sale: the order and amount (and «رفض الزبون» for a declined one). */
export function saleResultSummary(
    t: TFunction,
    sale: SaleDetails,
    kind: SaleResultKind,
): SummaryEntry[] | null {
    if (kind === 'expired') {
        return saleSummary(t, sale, ['order', 'amount']);
    }

    return kind === 'rejected'
        ? [
              ...saleSummary(t, sale, ['order', 'amount']),
              {
                  id: 'status',
                  label: t('rows.status'),
                  value: t('rejected.status'),
                  emphasis: true,
              },
          ]
        : null;
}
