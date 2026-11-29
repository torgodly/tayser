import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { formatDate } from '@/lib/format';

import type { OrderRow } from './types';

/**
 * The handover receipts printed from the orders' bulk bar («طباعة إيصالات التسليم»): one page per order (reference,
 * customer, products, amount, branch, order date and a signature line). Hidden on screen; the only thing printed.
 */
export function OrderReceipts({ orders }: { orders: OrderRow[] }) {
    const { t, i18n } = useTranslation('orders');

    return (
        <div data-print-receipts="" className="hidden print:block">
            {orders.map((order) => (
                <section
                    key={order.public_id}
                    className="flex break-after-page flex-col gap-2 p-8 text-sm"
                >
                    <h2 className="text-lg font-bold">
                        {t('receipt.title', { reference: order.reference })}
                    </h2>
                    <p>
                        {t('receipt.customer', {
                            name: order.customer.name,
                            phone: order.customer.phone,
                        })}
                    </p>
                    <p>{order.items.join(' + ')}</p>
                    <p>
                        {t('receipt.amount')}{' '}
                        <MoneyText dirham={order.total_amount} />
                    </p>
                    <p>{order.branch.name}</p>
                    <p>
                        {formatDate(order.created_at, i18n.language, {
                            dateStyle: 'long',
                        })}
                    </p>
                    <p className="pt-10">{t('receipt.signature')}</p>
                </section>
            ))}
        </div>
    );
}
