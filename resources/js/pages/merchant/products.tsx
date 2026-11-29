import type { ReactNode } from 'react';

import { ProductsScreen } from '@/features/products/products-screen';
import type { ProductsPageProps } from '@/features/products/types';
import { MerchantLayout } from '@/layouts/merchant-layout';

export default function Products(props: ProductsPageProps) {
    return <ProductsScreen {...props} />;
}

Products.layout = (page: ReactNode) => <MerchantLayout>{page}</MerchantLayout>;
