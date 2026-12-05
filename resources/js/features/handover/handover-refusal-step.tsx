import { CancelCircleIcon, SquareLock02Icon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialogActions } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { Button, buttonVariants } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { HandoverNotReady } from './handover-not-ready';
import { HandoverOtherBranch } from './handover-other-branch';
import type { HandoverRefusal } from './use-handover';

type HandoverRefusalStepProps = {
    refusal: HandoverRefusal;
    processing: boolean;
    onRetry: () => void;
    onScan: () => void;
    onTransfer: () => void;
    onClose: () => void;
};

function Actions({ children }: { children: ReactNode }) {
    return <ResultDialogActions>{children}</ResultDialogActions>;
}

/**
 * The refusals of MW-1.4, each in a taller window with the result 56 px under the title: «الرمز غير مطابق» with the
 * attempts left (4113:20316), «الطلب مقفل 15 دقيقة» with a closed padlock and the order (4113:20506), another
 * branch's order with «حوّل الطلب إلى …» (4113:20696), and «تعذّر التسليم» for an order not ready (4113:20896).
 */
export function HandoverRefusalStep({
    refusal,
    processing,
    onRetry,
    onScan,
    onTransfer,
    onClose,
}: HandoverRefusalStepProps) {
    const { t, i18n } = useTranslation('handover');
    const { attempts = 0, minutes = 15, reference } = refusal.details;

    if (refusal.reason === 'code_invalid') {
        return (
            <ResultPanel
                icon={CancelCircleIcon}
                tone="danger"
                title={t('wrong.title')}
                description={t('wrong.description', { count: attempts })}
                className="pt-14"
            >
                <Actions>
                    <Button size="xl" onClick={onScan}>
                        {t('wrong.rescan')}
                    </Button>
                    <Button size="xl" variant="ghost" onClick={onRetry}>
                        {t('wrong.manual')}
                    </Button>
                </Actions>
            </ResultPanel>
        );
    }

    if (refusal.reason === 'code_locked') {
        return (
            <ResultPanel
                icon={SquareLock02Icon}
                tone="danger"
                title={t('locked.title', {
                    minutes: formatNumber(minutes, i18n.language),
                })}
                description={t(
                    reference === undefined
                        ? 'locked.description'
                        : 'locked.description_order',
                    {
                        reference,
                    },
                )}
                className="pt-14"
            >
                <Actions>
                    <Link
                        href={merchant.help.url()}
                        className={buttonVariants({ size: 'xl' })}
                    >
                        {t('locked.support')}
                    </Link>
                    <Link
                        href={merchant.orders.url()}
                        className={buttonVariants({
                            variant: 'ghost',
                            size: 'xl',
                        })}
                    >
                        {t('locked.orders')}
                    </Link>
                </Actions>
            </ResultPanel>
        );
    }

    if (
        refusal.reason === 'other_branch' ||
        refusal.reason === 'other_branch_unnamed'
    ) {
        return (
            <HandoverOtherBranch
                refusal={refusal}
                processing={processing}
                onTransfer={onTransfer}
                onClose={onClose}
            />
        );
    }

    return <HandoverNotReady refusal={refusal} onClose={onClose} />;
}
