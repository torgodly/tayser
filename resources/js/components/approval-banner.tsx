import { UserCheck01Icon } from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Banner } from '@/components/banner';

type ApprovalBannerProps = {
    /** Who proposed the change ("محمد الحاسي"). */
    requestedBy: string;
    /** When, already formatted ("منذ ساعتين"). */
    requestedAt: string;
    /** The second approver or role, when known ("مدير الفرع"). */
    approver?: string;
    /** Approve / review action for the approver (BannerAction or a link). */
    action?: ReactNode;
    className?: string;
};

/**
 * ApprovalBanner «يحتاج موافقة ثانية» (maker–checker, ADR 0003): composed from Banner Warning (315:130) because the
 * design has no component for it (gap DS-G14). It says who proposed the change, when, and who must approve; the
 * change stays inactive until then.
 */
export function ApprovalBanner({
    requestedBy,
    requestedAt,
    approver,
    action,
    className,
}: ApprovalBannerProps) {
    const { t } = useTranslation('ui');

    return (
        <Banner
            tone="warning"
            icon={UserCheck01Icon}
            action={action}
            className={className}
        >
            <span className="font-bold">{t('approval.title')}</span>
            {' · '}
            {approver === undefined
                ? t('approval.requested', {
                      name: requestedBy,
                      time: requestedAt,
                  })
                : t('approval.requested_for', {
                      name: requestedBy,
                      time: requestedAt,
                      approver,
                  })}
        </Banner>
    );
}
