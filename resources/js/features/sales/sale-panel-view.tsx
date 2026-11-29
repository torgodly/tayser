import merchant from '@/routes/merchant';

import { CartSheet } from './cart-sheet';
import { cartOf } from './use-cart';
import { LinkSheet } from './link-sheet';
import { SaleOutcomeSheet } from './sale-outcome-sheet';
import { SaleResultDialog, type SaleResultKind } from './sale-result-dialog';
import { SaleWaitingSheet } from './sale-waiting-sheet';
import type { SaleDetails } from './types';

export type SaleOverride = 'cart' | 'link' | 'link-phone' | 'bank' | null;

type SalePanelViewProps = {
    sale: SaleDetails;
    override: SaleOverride;
    lastPhone: string | null;
    processing: boolean;
    onOverride: (override: SaleOverride) => void;
    onPost: (url: string, data?: Record<string, string>) => void;
    /** Check the customer again: the number sent last, or the phone step. */
    onRelink: () => void;
    onPhone: (phone: string) => void;
    onNewSale: () => void;
    onCancel: () => void;
    onClose: () => void;
};

/**
 * Which view of the sale shows (MW-1.2): a local step first (edit the cart, link, bank unreachable), else the link
 * step, waiting for the customer, confirmed, over the limit, pending activation, and the windows for not registered,
 * refused, expired and declined.
 */
export function SalePanelView(props: SalePanelViewProps) {
    const {
        sale,
        override,
        lastPhone,
        onOverride,
        onPost,
        onNewSale,
        onClose,
    } = props;
    const common = { sale, onNewSale, onClose, onCancel: props.onCancel };
    const result = (
        kind: SaleResultKind,
        onPrimary: () => void,
        onSecondary: () => void = onNewSale,
    ) => (
        <SaleResultDialog
            sale={sale}
            kind={kind}
            phone={lastPhone}
            processing={props.processing}
            onPrimary={onPrimary}
            onSecondary={onSecondary}
            onClose={onClose}
        />
    );

    if (override === 'bank') {
        return result('bank', props.onRelink, onClose);
    }

    if (override === 'cart') {
        return (
            <CartSheet
                session={sale.public_id}
                initial={cartOf(sale)}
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
                onPhone={props.onPhone}
                onUnreachable={() => onOverride('bank')}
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
                onPost(merchant.sales.resend.store.url(sale.public_id)),
            );
        case 'rejected_by_customer':
            return result('rejected', () => onOverride('cart'));
        case 'cancelled':
            return null;
    }

    switch (sale.outcome) {
        case 'over_limit':
            return <SaleOutcomeSheet {...common} kind="over_limit" />;
        case 'pending_activation':
            return <SaleOutcomeSheet {...common} kind="pending" />;
        case 'not_registered':
            return result('not_registered', props.onRelink, () =>
                onOverride('link-phone'),
            );
        default:
            return result('refused', () => onOverride('link-phone'));
    }
}
