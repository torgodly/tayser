import type { ReactNode } from 'react';

import { HomeScreen } from '@/features/merchant-home/home-screen';
import type { MerchantHomeProps } from '@/features/merchant-home/types';
import { MerchantLayout } from '@/layouts/merchant-layout';

export default function Dashboard(props: MerchantHomeProps) {
    return <HomeScreen {...props} />;
}

Dashboard.layout = (page: ReactNode) => <MerchantLayout>{page}</MerchantLayout>;
