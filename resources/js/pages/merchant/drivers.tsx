import type { ReactNode } from 'react';

import { DriversScreen } from '@/features/drivers/drivers-screen';
import type { DriversPageProps } from '@/features/drivers/types';
import { MerchantLayout } from '@/layouts/merchant-layout';

/** «السائقون» (MW-4.4), under «التسليم». */
export default function Drivers(props: DriversPageProps) {
    return <DriversScreen page={props} />;
}

Drivers.layout = (page: ReactNode) => <MerchantLayout>{page}</MerchantLayout>;
