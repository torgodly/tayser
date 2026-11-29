import {
    ArrowDataTransferHorizontalIcon,
    Cancel01Icon,
    CheckmarkCircle02Icon,
    PackageIcon,
    ViewIcon,
} from '@hugeicons/core-free-icons';

import type { OrderRow } from './types';

export type OrderRowAction =
    | 'open'
    | 'accept'
    | 'reject'
    | 'ready'
    | 'transfer';

/** What the ⋯ menu offers for a row: the panel always, and the decisions its status allows to those who may answer. */
export function actionsFor(
    order: OrderRow,
    canRespond: boolean,
    canTransfer: boolean,
): OrderRowAction[] {
    if (!canRespond) {
        return ['open'];
    }

    if (order.status === 'new') {
        return canTransfer
            ? ['open', 'accept', 'transfer', 'reject']
            : ['open', 'accept', 'reject'];
    }

    return order.status === 'accepted' || order.status === 'preparing'
        ? ['open', 'ready']
        : ['open'];
}

export const rowActionIcons = {
    open: ViewIcon,
    accept: CheckmarkCircle02Icon,
    reject: Cancel01Icon,
    ready: PackageIcon,
    transfer: ArrowDataTransferHorizontalIcon,
} as const;
