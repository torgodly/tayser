import {
    CancelCircleIcon,
    CheckmarkCircle02Icon,
    Loading03Icon,
    PencilEdit02Icon,
    ViewIcon,
} from '@hugeicons/core-free-icons';
import { cva } from 'class-variance-authority';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

/** The five canonical statuses of the Figma Status Badge (2112:141). */
export type CanonicalStatus =
    | 'draft'
    | 'in_progress'
    | 'in_review'
    | 'completed'
    | 'blocked';

/** Domain statuses mapped onto the canonical five ("cellOf · swapBadge" in the design). */
export const domainStatusMap = {
    paid: 'completed',
    active: 'completed',
    approved: 'completed',
    signed: 'completed',
    matched: 'completed',
    effective: 'completed',
    new: 'in_progress',
    scheduled: 'in_progress',
    in_transit: 'in_progress',
    shipping: 'in_progress',
    awaiting_you: 'in_review',
    due_soon: 'in_review',
    grace: 'in_review',
    pending_approval: 'in_review',
    rejected: 'blocked',
    overdue: 'blocked',
    suspended: 'blocked',
    expired: 'blocked',
    failed: 'blocked',
    draft: 'draft',
} as const satisfies Record<string, CanonicalStatus>;

export type DomainStatus = keyof typeof domainStatusMap;

const statusIcons = {
    draft: PencilEdit02Icon,
    in_progress: Loading03Icon,
    in_review: ViewIcon,
    completed: CheckmarkCircle02Icon,
    blocked: CancelCircleIcon,
} as const;

const statusBadgeVariants = cva(
    'inline-flex shrink-0 items-center justify-center rounded-full text-xs font-medium whitespace-nowrap',
    {
        variants: {
            status: {
                draft: 'bg-muted text-foreground-secondary',
                in_progress: 'bg-info-subtle text-info-subtle-foreground',
                in_review: 'bg-warning-subtle text-warning-subtle-foreground',
                completed: 'bg-success-subtle text-success-subtle-foreground',
                blocked:
                    'bg-destructive-subtle text-destructive-subtle-foreground',
            },
            type: {
                label: 'h-7 gap-1.5 ps-2.5 pe-2',
                icon: 'size-7',
            },
        },
    },
);

/** Each status icon uses its Icon/<tone> token (2112:116), not the text colour. */
const statusIconColors = {
    draft: 'text-icon-secondary',
    in_progress: 'text-icon-info',
    in_review: 'text-icon-warning',
    completed: 'text-icon-success',
    blocked: 'text-icon-destructive',
} as const;

type StatusBadgeProps = {
    status: DomainStatus;
    type?: 'label' | 'icon';
    className?: string;
};

/** The canonical Status Badge: a domain status shown as one of five tones with its icon; label pill (h28) or icon circle (28). */
export function StatusBadge({
    status,
    type = 'label',
    className,
}: StatusBadgeProps) {
    const { t } = useTranslation('ui');
    const canonical = domainStatusMap[status];
    const label = t(`status.${status}`);

    return (
        <span
            data-slot="status-badge"
            data-status={canonical}
            title={type === 'icon' ? label : undefined}
            className={cn(
                statusBadgeVariants({ status: canonical, type }),
                className,
            )}
        >
            <Icon
                icon={statusIcons[canonical]}
                size="sm"
                className={statusIconColors[canonical]}
            />
            {type === 'label' ? (
                label
            ) : (
                <span className="sr-only">{label}</span>
            )}
        </span>
    );
}
