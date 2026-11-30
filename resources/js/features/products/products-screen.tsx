import { DashboardSquare01Icon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { PanelPage } from '@/components/panel-page';

import { BundlesPanel } from './bundles/bundles-panel';
import { ProductCreateSheet } from './create/product-create-sheet';
import { ImportFlow } from './import/import-flow';
import { LastImportNotice } from './import/last-import-notice';
import { BulkDialogs, type BulkAction } from './bulk-dialogs';
import { OfflineDialog } from './offline-dialog';
import { PriceNoticeAlert } from './price-notice-alert';
import { PriceNoticeContext, type PriceNotice } from './price-notice';
import { ProductKpis } from './product-kpis';
import { ProductPanels } from './product-panels';
import { ProductsEmpty } from './products-empty';
import { ProductsHeaderActions } from './products-header-actions';
import { ProductsNotices } from './products-notices';
import { ProductsTable } from './products-table';
import { PublishReviewDialog } from './review/publish-review-dialog';
import type { ProductsPageProps } from './types';
import { useProductsSummary } from './use-products-summary';
import { useProductsUrl } from './use-products-url';

/**
 * «المنتجات» (MW-2.0 4103:41324): the header actions (new product, Excel import, bundles), the store and price
 * notices, the KPI tabs and the product table; a store without products sees how to start (4103:41479). Every panel
 * of MW-2.1 – MW-2.4 opens over the list.
 */
export function ProductsScreen(page: ProductsPageProps) {
    const { t } = useTranslation('products');
    const url = useProductsUrl();
    const [creating, setCreating] = useState(false);
    const [importing, setImporting] = useState(false);
    const [bundles, setBundles] = useState(false);
    const [bulk, setBulk] = useState<BulkAction | null>(null);
    const [notice, setNotice] = useState<PriceNotice | null>(null);
    const [focusField, setFocusField] = useState<string | null>(null);
    const empty = page.setup !== null;

    return (
        <PriceNoticeContext value={setNotice}>
            <PanelPage
                title={t('title')}
                icon={DashboardSquare01Icon}
                description={useProductsSummary(page, notice)}
                actions={
                    page.can.manage && (
                        <ProductsHeaderActions
                            onNew={() => setCreating(true)}
                            onImport={() => setImporting(true)}
                            onBundles={() => setBundles(true)}
                        />
                    )
                }
            >
                {notice !== null && (
                    <PriceNoticeAlert
                        notice={notice}
                        panelOpen={url.panel !== null}
                        onChange={setNotice}
                        onEdit={(check) => {
                            setFocusField(check.field);
                            url.openProduct(check.publicId, check.panel);
                        }}
                    />
                )}
                {page.last_import !== null && notice === null && (
                    <LastImportNotice last={page.last_import} />
                )}
                <ProductsNotices
                    store={page.store.status}
                    canManage={page.can.manage}
                />
                {empty ? (
                    <ProductsEmpty
                        setup={page.setup}
                        canManage={page.can.manage}
                        onNew={() => setCreating(true)}
                    />
                ) : (
                    <>
                        <ProductKpis
                            counts={page.counts}
                            tab={page.filters.tab}
                            onTab={url.setTab}
                        />
                        <ProductsTable
                            page={page}
                            check={
                                notice?.kind === 'check' ? notice.check : null
                            }
                            onEdit={(publicId) => {
                                setFocusField(null);
                                url.openProduct(publicId, 'quick');
                            }}
                            onBulk={(action, publicIds) =>
                                setBulk({ action, publicIds })
                            }
                        />
                    </>
                )}
                <ProductPanels page={page} url={url} focusField={focusField} />
                {creating && (
                    <ProductCreateSheet
                        page={page}
                        onClose={() => setCreating(false)}
                    />
                )}
                {page.review !== null && (
                    <PublishReviewDialog
                        key={page.review.public_id}
                        review={page.review}
                        onClose={url.closeReview}
                    />
                )}
                <ImportFlow
                    branches={page.branches}
                    current={page.import}
                    choosing={importing}
                    onChoose={setImporting}
                    onClose={url.closeImport}
                />
                {bundles && (
                    <BundlesPanel
                        bundles={page.bundles}
                        onClose={() => setBundles(false)}
                    />
                )}
                <BulkDialogs
                    bulk={bulk}
                    rows={page.products.data}
                    onClose={() => setBulk(null)}
                />
                <OfflineDialog />
            </PanelPage>
        </PriceNoticeContext>
    );
}
