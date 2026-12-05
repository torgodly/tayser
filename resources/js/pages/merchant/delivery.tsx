import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { DeliveryScreen } from '@/features/delivery/delivery-screen';
import type { DeliveryPageProps } from '@/features/delivery/types';
import { HandoverDialog } from '@/features/handover/handover-dialog';
import { MerchantLayout } from '@/layouts/merchant-layout';

/** «التسليم» (MW-4); an order ready at the branch opens the global handover window (MW-1.4). */
export default function Delivery(props: DeliveryPageProps) {
    const { shell } = usePage().props;
    const [handover, setHandover] = useState(false);
    const codeLength = shell?.pickup_code_length ?? 4;

    return (
        <>
            <DeliveryScreen
                page={props}
                codeLength={codeLength}
                onHandover={() => setHandover(true)}
            />
            <HandoverDialog
                open={handover}
                onOpenChange={setHandover}
                codeLength={codeLength}
            />
        </>
    );
}

Delivery.layout = (page: ReactNode) => <MerchantLayout>{page}</MerchantLayout>;
