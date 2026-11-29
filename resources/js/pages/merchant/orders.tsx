import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { HandoverDialog } from '@/features/handover/handover-dialog';
import { OrdersScreen } from '@/features/orders/orders-screen';
import type { OrdersPageProps } from '@/features/orders/types';
import { MerchantLayout } from '@/layouts/merchant-layout';

/** «الطلبات» (MW-3); a ready order's «تسليم برمز الاستلام» opens the global handover window (MW-1.4). */
export default function Orders(props: OrdersPageProps) {
    const { shell } = usePage().props;
    const [handover, setHandover] = useState(false);

    return (
        <>
            <OrdersScreen page={props} onHandover={() => setHandover(true)} />
            <HandoverDialog
                open={handover}
                onOpenChange={setHandover}
                codeLength={shell?.pickup_code_length ?? 4}
            />
        </>
    );
}

Orders.layout = (page: ReactNode) => <MerchantLayout>{page}</MerchantLayout>;
