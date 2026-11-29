import {
    CancelCircleIcon,
    CheckmarkCircle02Icon,
    Loading03Icon,
    PencilEdit02Icon,
    ViewIcon,
} from '@hugeicons/core-free-icons';
import { cva } from 'class-variance-authority';
import { useTranslation } from 'react-i18next';

import {
    toneOf,
    type StatusDomain,
    type StatusTone,
} from '@/components/status-tones';
import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

/** The five canonical statuses of the Figma Status Badge (2112:141). */
export type CanonicalStatus = Exclude<StatusTone, 'neutral'>;

/** Generic words mapped onto the canonical five ("cellOf · swapBadge" in the design), labelled from `ui.status`. */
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
    neutral: null,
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
                neutral: 'bg-muted px-2.5 text-foreground-secondary',
            },
            type: { label: 'h-7 gap-1.5 ps-2.5 pe-2', icon: 'size-7' },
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
    neutral: '',
} as const;

type StatusBadgeProps = (
    | { status: DomainStatus; domain?: never }
    | { domain: StatusDomain; status: string }
) & { type?: 'label' | 'icon'; className?: string };

/**
 * The canonical Status Badge: a status shown as one of five tones with its icon; label pill (h28) or icon circle (28).
 * With `domain`, `status` is that enum's value ("order_status", "ready") labelled from the server's enum words.
 */
export function StatusBadge({
    type = 'label',
    className,
    ...props
}: StatusBadgeProps) {
    const { t } = useTranslation(['ui', 'statuses']);
    const tone: StatusTone =
        props.domain === undefined
            ? domainStatusMap[props.status]
            : toneOf(props.domain, props.status);
    const label =
        props.domain === undefined
            ? t(`ui:status.${props.status}`)
            : t(`statuses:${props.domain}.${props.status}`);
    const icon = statusIcons[tone];

    return (
        <span
            data-slot="status-badge"
            data-status={tone}
            title={type === 'icon' ? label : undefined}
            className={cn(
                statusBadgeVariants({ status: tone, type }),
                className,
            )}
        >
            {icon !== null && (
                <Icon
                    icon={icon}
                    size="sm"
                    className={statusIconColors[tone]}
                />
            )}
            {type === 'label' ? (
                label
            ) : (
                <span className="sr-only">{label}</span>
            )}
        </span>
    );
}
