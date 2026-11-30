import {
    CancelCircleIcon,
    CheckmarkCircle02Icon,
    PencilEdit02Icon,
    ViewIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';
import { Icon, type IconProps } from '@/components/ui/icon';

import type { ProductVisibility } from './types';

/** What «الظهور» shows: the product's visibility, or a price state of today (MW-2.0 4103:43242 / 4103:43087). */
export type RowBadge = ProductVisibility | 'price_changed' | 'price_check';

const badges = {
    published: { tone: 'success', icon: CheckmarkCircle02Icon },
    after_activation: { tone: 'warning', icon: ViewIcon },
    auto_hidden: { tone: 'warning', icon: ViewIcon },
    price_changed: { tone: 'warning', icon: ViewIcon },
    price_check: { tone: 'danger', icon: CancelCircleIcon },
    draft: { tone: 'neutral', icon: PencilEdit02Icon },
    archived: { tone: 'danger', icon: CancelCircleIcon },
    hidden: { tone: 'neutral', icon: null },
    store_hidden: { tone: 'neutral', icon: null },
} as const;

/** Table Status Badge (MW-2.0 4103:41403): h22, the label then a 16 px icon at the inline end. */
function CellBadge({
    tone,
    icon,
    label,
}: {
    tone: 'success' | 'warning' | 'danger' | 'neutral';
    icon: IconProps['icon'] | null;
    label: string;
}) {
    return (
        <Badge
            tone={tone}
            className={
                icon === null
                    ? 'h-5.5 rounded-md px-3 text-foreground-secondary'
                    : 'h-5.5 gap-1.5 ps-2.5 pe-2 [&>svg]:size-4'
            }
        >
            {label}
            {icon !== null && <Icon icon={icon} size="sm" />}
        </Badge>
    );
}

/**
 * «الظهور»: what customers see of the product: published, after the store's activation, hidden while sold out
 * everywhere, a draft, archived, hidden by Tayser or by the store («مخفي», a neutral tag); or today's price state:
 * «معدّل اليوم» after a change, «مرفوض» while a large change waits for confirmation.
 */
export function VisibilityBadge({ value }: { value: RowBadge }) {
    const { t } = useTranslation('products');

    return (
        <CellBadge
            tone={badges[value].tone}
            icon={badges[value].icon}
            label={t(`visibility.${value}`)}
        />
    );
}

/** «التقسيط»: whether the product's category sells on installments. */
export function InstallmentBadge({ allowed }: { allowed: boolean }) {
    const { t } = useTranslation('products');

    return (
        <CellBadge
            tone={allowed ? 'success' : 'danger'}
            icon={allowed ? CheckmarkCircle02Icon : CancelCircleIcon}
            label={t(
                allowed ? 'installments.allowed' : 'installments.not_allowed',
            )}
        />
    );
}
