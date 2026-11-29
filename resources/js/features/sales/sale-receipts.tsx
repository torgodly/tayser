import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { formatDate } from '@/lib/format';

import { saleNumber } from './sales-columns';
import type { SaleRow } from './types';

/**
 * The handover receipts printed from the sales list's bulk bar: one block per sale (number, customer, products,
 * amount, date and a signature line). Hidden on screen; when printing receipts, it is the only thing printed.
 */
export function SaleReceipts({ sales }: { sales: SaleRow[] }) {
    const { t, i18n } = useTranslation('sales');

    return (
        <div data-print-receipts="" className="hidden print:block">
            {sales.map((sale) => (
                <section
                    key={sale.public_id}
                    className="flex break-after-page flex-col gap-2 p-8 text-sm"
                >
                    <h2 className="text-lg font-bold">
                        {t('receipt.title', { number: saleNumber(sale) })}
                    </h2>
                    <p>
                        {t('receipt.customer', {
                            name: sale.customer?.name ?? t('table.no_customer'),
                        })}
                    </p>
                    <p>
                        {[
                            t('table.items', { count: sale.items.count }),
                            ...sale.items.names,
                        ].join(' · ')}
                    </p>
                    <p>
                        {t('receipt.amount')} <MoneyText dirham={sale.amount} />
                    </p>
                    <p>
                        {formatDate(sale.created_at, i18n.language, {
                            dateStyle: 'long',
                            timeStyle: 'short',
                        })}
                    </p>
                    <p className="pt-10">{t('receipt.signature')}</p>
                </section>
            ))}
        </div>
    );
}
