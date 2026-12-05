import {
    ArrowTurnBackwardIcon,
    Calendar03Icon,
    CancelCircleIcon,
    DeliveryTruck01Icon,
    MessageNotification01Icon,
    Money03Icon,
    PasswordValidationIcon,
    UserAdd01Icon,
    UserSwitchIcon,
    ViewIcon,
} from '@hugeicons/core-free-icons';

import type { IconProps } from '@/components/ui/icon';

import type { DeliveryRow } from './types';

/** A step on an order, from its ⋯ menu or its panel. */
export type DeliveryStep =
    | 'open'
    | 'assign'
    | 'dispatch'
    | 'resend'
    | 'code'
    | 'failure'
    | 'reschedule'
    | 'return'
    | 'cash'
    | 'handover';

export const stepIcons: Record<DeliveryStep, IconProps['icon']> = {
    open: ViewIcon,
    assign: UserAdd01Icon,
    dispatch: DeliveryTruck01Icon,
    resend: MessageNotification01Icon,
    code: PasswordValidationIcon,
    failure: CancelCircleIcon,
    reschedule: Calendar03Icon,
    return: ArrowTurnBackwardIcon,
    cash: Money03Icon,
    handover: PasswordValidationIcon,
};

/** Reassigning an assigned order uses the same window with another glyph. */
export const reassignIcon = UserSwitchIcon;

/** What can be done with an order where it sits on the board, the panel's primary step first. */
export function stepsFor(
    row: Pick<DeliveryRow, 'tab' | 'delivery'>,
): DeliveryStep[] {
    switch (row.tab) {
        case 'awaiting_driver':
            return ['assign'];
        case 'assigned':
            return row.delivery?.sms_status === 'failed'
                ? ['dispatch', 'resend', 'assign']
                : ['dispatch', 'assign'];
        case 'with_driver':
            return ['code', 'failure'];
        case 'failed':
            return ['reschedule', 'return'];
        case 'awaiting_cash':
            return ['cash'];
        case 'in_branch':
            return ['handover'];
        default:
            return [];
    }
}
