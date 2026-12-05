import {
    Cancel01Icon,
    CheckmarkCircle02Icon,
    PackageReceiveIcon,
    QrCodeIcon,
    ViewIcon,
} from '@hugeicons/core-free-icons';

import type { ReplacementRow } from './types';

export type ReplacementRowAction =
    | 'open'
    | 'accept'
    | 'reject'
    | 'arrived'
    | 'handover';

/** What the ⋯ menu offers: the panel always, and the next decision the request's status allows. */
export function actionsFor(request: ReplacementRow): ReplacementRowAction[] {
    switch (request.status) {
        case 'new':
            return ['open', 'accept', 'reject'];
        case 'accepted_for_inspection':
            return ['open', 'arrived'];
        case 'replacement_ready':
            return ['open', 'handover'];
        default:
            return ['open'];
    }
}

export const rowActionIcons = {
    open: ViewIcon,
    accept: CheckmarkCircle02Icon,
    reject: Cancel01Icon,
    arrived: PackageReceiveIcon,
    handover: QrCodeIcon,
} as const;
