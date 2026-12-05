import { useEffect, useRef, useState } from 'react';

import type { OrderRowAction } from './order-row-actions';
import type { OrderDetails, OrderRow } from './types';
import type { useOrderFlow } from './use-order-flow';
import type { useOrdersUrl } from './use-orders-url';

/**
 * The row's ⋯ menu (MW-3.0): «عرض الطلب» opens the side panel; a decision («قبول الطلب», «رفض الطلب», «جاهز للتسليم»)
 * loads the order for its window but opens only the window, never the panel under it. Once that decision is over
 * without an outcome window (Escape, «تراجع», a toast), the order closes and focus goes back to the row's ⋯ trigger.
 * `fromRow` is the order whose decision began in the menu; the page keeps its panel shut.
 */
export function useRowDecisions(
    order: OrderDetails | null,
    flow: ReturnType<typeof useOrderFlow>,
    url: ReturnType<typeof useOrdersUrl>,
) {
    const [fromRow, setFromRow] = useState<string | null>(null);
    // The decision this hook has already closed (or handed to an outcome window, which closes the order itself).
    const settledFor = useRef<string | null>(null);
    const loaded = fromRow !== null && order?.public_id === fromRow;
    const over = loaded && flow.step === null && flow.result === null;
    const outcome = flow.result !== null;

    useEffect(() => {
        if (fromRow === null || settledFor.current === fromRow) {
            return;
        }

        if (outcome) {
            settledFor.current = fromRow;
        } else if (over) {
            settledFor.current = fromRow;
            url.closeOrder(fromRow, 'menu');
        }
    }, [fromRow, outcome, over, url]);

    const onAction = (action: OrderRowAction, row: OrderRow) => {
        if (action === 'transfer') {
            flow.setStep({ name: 'transfer', row });

            return;
        }

        if (action === 'open') {
            setFromRow(null);
        } else {
            settledFor.current = null;
            setFromRow(row.public_id);
            flow.setStep({
                name: action === 'reject' ? 'reasons' : action,
                order: row.public_id,
            });
        }

        url.openOrder(row.public_id);
    };

    return { fromRow, onAction };
}
