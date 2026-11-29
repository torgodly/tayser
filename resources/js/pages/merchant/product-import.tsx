import type { ReactNode } from 'react';

import { ProductImportScreen } from '@/features/products/import/product-import-screen';
import type { ProductImport as ProductImportResult } from '@/features/products/types';
import { MerchantLayout } from '@/layouts/merchant-layout';

export default function ProductImport({
    import: result,
}: {
    import: ProductImportResult;
}) {
    return <ProductImportScreen result={result} />;
}

ProductImport.layout = (page: ReactNode) => (
    <MerchantLayout>{page}</MerchantLayout>
);
