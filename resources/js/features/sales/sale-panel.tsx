import { router } from '@inertiajs/react';
import { useState } from 'react';

import merchant from '@/routes/merchant';

import { CancelSaleDialog } from './cancel-sale-dialog';
import { CartSheet } from './cart-sheet';
import { LinkSheet } from './link-sheet';
import { SaleOutcomeSheet } from './sale-outcome-sheet';
import { SaleResultDialog } from './sale-result-dialog';
import { SaleWaitingSheet } from './sale-waiting-sheet';
import type { SaleDetails } from './types';

type Override = 'cart' | 'link' | 'link-phone' | 'cancel' | 'bank' | null;

type SalePanelProps = {
    sale: SaleDetails;
    /** The number last sent from this page, to send the sign-up link or retry the check again. */
    lastPhone: string | null;
    onPhone: (phone: string) => void;
    onNewSale: () => void;
    onClose: () => void;
};

/**
 * The open sale's panel (MW-1.2), chosen from its status and the link outcome: the link step, waiting for the
 * customer, confirmed, over the limit, pending activation, and the windows for not registered, refused, expired,
 * declined, bank unreachable and cancel. Keyed by status and outcome, so a new answer resets the local step.
 */
export function SalePanel({
    sale,
    lastPhone,
    onPhone,
    onNewSale,
    onClose,
}: SalePanelProps) {
    const [override, setOverride] = useState<Override>(null);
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
    const relink = () =>
        lastPhone === null
            ? setOverride('link-phone')
            : post(merchant.sales.link.store.url(sale.public_id), {
                  phone: lastPhone,
              });
    const common = {
        sale,
        onNewSale,
        onClose,
        onCancel: () => setOverride('cancel'),
    };
    const result = (
        kind: Parameters<typeof SaleResultDialog>[0]['kind'],
        onPrimary: () => void,
        onSecondary: () => void = onNewSale,
    ) => (
        <SaleResultDialog
            sale={sale}
            kind={kind}
            processing={processing}
            onPrimary={onPrimary}
            onSecondary={onSecondary}
            onClose={onClose}
        />
    );

    if (override === 'cancel') {
        return (
            <CancelSaleDialog sale={sale} onClose={() => setOverride(null)} />
        );
    }

    if (override === 'bank') {
        return result('bank', relink, onClose);
    }

    if (override === 'cart') {
        const initial = sale.lines.map((line) => ({
            ...line,
            name: line.name ?? '',
            variant: line.variant,
            category: null,
            available: null,
        }));

        return (
            <CartSheet
                session={sale.public_id}
                initial={initial}
                onClose={onClose}
            />
        );
    }

    if (
        override === 'link' ||
        override === 'link-phone' ||
        (sale.status === 'cart' && sale.outcome === null)
    ) {
        return (
            <LinkSheet
                sale={sale}
                initialMethod={override === 'link-phone' ? 'phone' : 'qr'}
                onPhone={onPhone}
                onUnreachable={() => setOverride('bank')}
                onClose={onClose}
            />
        );
    }

    switch (sale.status) {
        case 'awaiting_customer':
            return <SaleWaitingSheet {...common} />;
        case 'confirmed':
            return <SaleOutcomeSheet {...common} kind="confirmed" />;
        case 'expired':
            return result('expired', () =>
                post(merchant.sales.resend.store.url(sale.public_id)),
            );
        case 'rejected_by_customer':
            return result('rejected', () => setOverride('cart'));
        case 'cancelled':
            return null;
        default:
            break;
    }

    switch (sale.outcome) {
        case 'over_limit':
            return <SaleOutcomeSheet {...common} kind="over_limit" />;
        case 'pending_activation':
            return <SaleOutcomeSheet {...common} kind="pending" />;
        case 'not_registered':
            return result('not_registered', relink, () =>
                setOverride('link-phone'),
            );
        default:
            return result('refused', () => setOverride('link-phone'));
    }
}
