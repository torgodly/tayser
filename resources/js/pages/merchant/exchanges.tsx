import type { ReactNode } from 'react';

import { ReplacementsScreen } from '@/features/replacements/replacements-screen';
import type { ReplacementsPageProps } from '@/features/replacements/types';
import { MerchantLayout } from '@/layouts/merchant-layout';

/** «الاستبدال» (MW-5): replacement requests for defective products. */
export default function Exchanges(props: ReplacementsPageProps) {
    return <ReplacementsScreen page={props} />;
}

Exchanges.layout = (page: ReactNode) => <MerchantLayout>{page}</MerchantLayout>;
