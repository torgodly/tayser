import type { TFunction } from 'i18next';

import type { SummaryEntry } from '@/components/summary-list';
import { formatDate, formatMoney, formatRelativeDateTime } from '@/lib/format';

import type { ReplacementDetails } from './types';

const day = (value: string, locale: string) =>
    formatDate(value, locale, { day: 'numeric', month: 'long' });

/** «تلفزيون» for the product's noun, else «المنتج». */
export const productNoun = (t: TFunction, request: ReplacementDetails) =>
    request.product.noun ?? t('replacements:panel.product_fallback');

/** «لا تتغير · 12 × 240.00 د.ل», or «كاش · لا يتغير». */
export function planValue(
    t: TFunction,
    request: ReplacementDetails,
    locale: string,
): string {
    return request.plan === null || request.plan.monthly_amount === null
        ? t('replacements:panel.rows.cash')
        : t('replacements:panel.rows.plan_value', {
              months: request.plan.months,
              amount: formatMoney(request.plan.monthly_amount, locale),
          });
}

/** The branch's own stock of the product, for «البديل في المخزون». */
export const ownStock = (request: ReplacementDetails) =>
    request.stock.find((branch) => branch.own)?.available ?? 0;

function middleRows(
    t: TFunction,
    request: ReplacementDetails,
    locale: string,
): [string, string, boolean?][] {
    const rows = 'replacements:panel.rows';
    const order: [string, string] = ['original_order', request.order.reference];

    switch (request.status) {
        case 'accepted_for_inspection':
            return [
                [
                    'method',
                    t(
                        `replacements:methods.${request.inspection_method ?? 'customer_brings'}`,
                    ),
                ],
                order,
            ];
        case 'inspecting': {
            const stock = ownStock(request);

            return [
                [
                    'arrived',
                    formatRelativeDateTime(
                        request.received_at ?? request.created_at,
                        locale,
                    ),
                ],
                stock > 0
                    ? [
                          'in_stock',
                          t(`${rows}.in_stock_value`, { count: stock }),
                      ]
                    : ['in_stock', t(`${rows}.out_of_stock`), false],
            ];
        }
        case 'replacement_ready':
            return [
                [
                    'handover',
                    t(`${rows}.pickup_value`, {
                        branch:
                            request.replacement_branch?.name ??
                            request.branch.name,
                    }),
                ],
                order,
            ];
        case 'no_replacement':
            return [
                [
                    'supplier',
                    t(`${rows}.supplier_value`, {
                        days: request.supplier_days,
                    }),
                    true,
                ],
                order,
            ];
        case 'replaced':
            return [
                [
                    'replaced_at',
                    day(request.replaced_at ?? request.created_at, locale),
                ],
                order,
            ];
        case 'rejected':
        case 'disputed':
            return [
                [
                    'reason',
                    t(
                        `replacements:reasons.${request.rejection_reason ?? 'other'}`,
                    ),
                ],
                ...(request.rejection_note === null
                    ? []
                    : [['note', request.rejection_note] as [string, string]]),
                ...(request.status === 'rejected' &&
                request.dispute_by !== null &&
                request.arbitration_decision === null
                    ? [
                          [
                              'dispute_by',
                              formatRelativeDateTime(
                                  request.dispute_by,
                                  locale,
                              ),
                          ] as [string, string],
                      ]
                    : []),
            ];
        default:
            return [
                [
                    'since_delivery',
                    t(`${rows}.window`, {
                        count: request.window_day,
                        total: request.window_days,
                    }),
                ],
                order,
            ];
    }
}

/**
 * The panel's details box (MW-5.1), as each state draws it: the customer (abbreviated, masked phone), what the state
 * needs (days since delivery, how the product reaches the branch, its arrival and the stock, the supplier, the
 * reason), Tayser's ruling once given, and the plan, which never changes.
 */
export function replacementSummary(
    t: TFunction,
    request: ReplacementDetails,
    locale: string,
): SummaryEntry[] {
    const rows = 'replacements:panel.rows';
    const arbitration: [string, string][] =
        request.arbitration_decision === null
            ? []
            : [
                  [
                      'arbitration',
                      request.arbitration_decision === 'replace'
                          ? t(`${rows}.arbitration_replace`, {
                                date: day(
                                    request.replace_by ?? request.created_at,
                                    locale,
                                ),
                            })
                          : t(`${rows}.arbitration_uphold`),
                  ],
                  ...(request.arbitration_note === null
                      ? []
                      : [
                            ['arbitration_note', request.arbitration_note] as [
                                string,
                                string,
                            ],
                        ]),
              ];

    return [
        {
            id: 'customer',
            label: t(
                `${rows}.customer_${request.customer.gender === 'female' ? 'female' : 'male'}`,
            ),
            value: t(`${rows}.customer_value`, {
                name: request.customer.name,
                phone: request.customer.phone,
            }),
        },
        ...[...middleRows(t, request, locale), ...arbitration].map(
            ([id, value, emphasis]) => ({
                id,
                label: t(`${rows}.${id}`),
                value,
                emphasis,
            }),
        ),
        {
            id: 'plan',
            label: t(`${rows}.plan`),
            value: planValue(t, request, locale),
        },
    ];
}
