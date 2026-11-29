import {
    AlertCircleIcon,
    CheckmarkCircle02Icon,
    Clock01Icon,
    File02Icon,
    InformationCircleIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { StatusBadge, type DomainStatus } from '@/components/status-badge';
import { Badge, BadgeDot, CountBadge } from '@/components/ui/badge';
import { Icon } from '@/components/ui/icon';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const tones = {
    neutral: File02Icon,
    success: CheckmarkCircle02Icon,
    warning: Clock01Icon,
    danger: AlertCircleIcon,
    info: InformationCircleIcon,
} as const;

const toneNames = ['neutral', 'success', 'warning', 'danger', 'info'] as const;
const styles = ['subtle', 'outline', 'solid'] as const;
const sizes = ['default', 'sm'] as const;
const statuses = [
    'draft',
    'new',
    'pending_approval',
    'paid',
    'rejected',
] satisfies DomainStatus[];

/** Badge (312:275), Status Badge (2112:141) and Count Badge (312:282). */
export function BadgesPreview() {
    const { t } = useTranslation('kit');

    return (
        <>
            <PreviewSection
                id="badges"
                title={t('sections.badges')}
                figmaNode="312:275"
            >
                {toneNames.map((tone) => (
                    <PreviewRow key={tone} label={tone}>
                        {sizes.map((size) =>
                            styles.map((variant) => (
                                <div
                                    key={`${size}-${variant}`}
                                    className="flex items-center gap-2"
                                >
                                    <Badge
                                        tone={tone}
                                        variant={variant}
                                        size={size}
                                    >
                                        {t('sample.badge')}
                                    </Badge>
                                    <Badge
                                        tone={tone}
                                        variant={variant}
                                        size={size}
                                    >
                                        <BadgeDot />
                                        {t('sample.badge')}
                                    </Badge>
                                    <Badge
                                        tone={tone}
                                        variant={variant}
                                        size={size}
                                    >
                                        <Icon icon={tones[tone]} />
                                        {t('sample.badge')}
                                    </Badge>
                                </div>
                            )),
                        )}
                    </PreviewRow>
                ))}
            </PreviewSection>
            <PreviewSection
                id="status-badges"
                title={t('sections.status_badges')}
                figmaNode="2112:141"
            >
                <PreviewRow label="label · icon">
                    {statuses.map((status) => (
                        <div key={status} className="flex items-center gap-2">
                            <StatusBadge status={status} />
                            <StatusBadge status={status} type="icon" />
                        </div>
                    ))}
                </PreviewRow>
            </PreviewSection>
            <PreviewSection
                id="count-badges"
                title={t('sections.count_badges')}
                figmaNode="312:282"
            >
                <PreviewRow label="dot · count">
                    <CountBadge type="dot" tone="danger" />
                    <CountBadge type="dot" tone="brand" />
                    <CountBadge tone="danger">{3}</CountBadge>
                    <CountBadge tone="brand">{12}</CountBadge>
                </PreviewRow>
            </PreviewSection>
        </>
    );
}
