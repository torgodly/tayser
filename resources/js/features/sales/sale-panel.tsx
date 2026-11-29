import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';

import merchant from '@/routes/merchant';

import { CancelSaleDialog } from './cancel-sale-dialog';
import { SalePanelView, type SaleOverride } from './sale-panel-view';
import type { SaleDetails } from './types';

type SalePanelProps = {
    sale: SaleDetails;
    /** The number last sent from this page, to send the sign-up link or retry the check again. */
    lastPhone: string | null;
    onPhone: (phone: string) => void;
    onNewSale: () => void;
    onClose: () => void;
};

/**
 * The open sale's panel (MW-1.2): the view for its status and link outcome, a local step (edit the cart, link again,
 * bank unreachable) and «إلغاء الطلب؟» over it. The confirm opens on top of the sheet, so closing it (Escape or
 * «تراجع») puts focus back on the button that opened it. Keyed by status and outcome by the page.
 */
export function SalePanel({
    sale,
    lastPhone,
    onPhone,
    onNewSale,
    onClose,
}: SalePanelProps) {
    const [override, setOverride] = useState<SaleOverride>(null);
    const [cancelling, setCancelling] = useState(false);
    const cancelTrigger = useRef<HTMLElement | null>(null);
    const [processing, setProcessing] = useState(false);
    const post = (url: string, data: Record<string, string> = {}) =>
        router.post(url, data, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onHttpException: () => {
                setOverride('bank');

                return false;
            },
        });

    return (
        <>
            <SalePanelView
                sale={sale}
                override={override}
                lastPhone={lastPhone}
                processing={processing}
                onOverride={setOverride}
                onPost={post}
                onRelink={() =>
                    lastPhone === null
                        ? setOverride('link-phone')
                        : post(merchant.sales.link.store.url(sale.public_id), {
                              phone: lastPhone,
                          })
                }
                onPhone={onPhone}
                onNewSale={onNewSale}
                onCancel={() => {
                    cancelTrigger.current =
                        document.activeElement instanceof HTMLElement
                            ? document.activeElement
                            : null;
                    setCancelling(true);
                }}
                onClose={onClose}
            />
            {cancelling && (
                <CancelSaleDialog
                    sale={sale}
                    onClose={() => {
                        setCancelling(false);
                        window.setTimeout(
                            () => cancelTrigger.current?.focus(),
                            0,
                        );
                    }}
                />
            )}
        </>
    );
}
