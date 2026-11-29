import {
    CancelCircleIcon,
    HourglassIcon,
    LockKeyIcon,
} from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Button, buttonVariants } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { HandoverRefusal } from './use-handover';

type HandoverRefusalStepProps = {
    refusal: HandoverRefusal;
    onRetry: () => void;
    onClose: () => void;
};

function Actions({ children }: { children: ReactNode }) {
    return <div className="flex flex-col gap-2.5 pt-3 pb-8.5">{children}</div>;
}

/**
 * The refusals of MW-1.4: «الرمز غلط» with the attempts left (4113:20316), «الرمز مقفول» after 3 (4113:20506), «الرمز
 * لطلب في فرع آخر» (4113:20696), and an order that is not ready to hand over.
 */
export function HandoverRefusalStep({
    refusal,
    onRetry,
    onClose,
}: HandoverRefusalStepProps) {
    const { t, i18n } = useTranslation('handover');
    const { attempts = 0, minutes = 15, branch = '' } = refusal.details;

    if (refusal.reason === 'code_invalid') {
        return (
            <>
                <ResultPanel
                    icon={CancelCircleIcon}
                    tone="danger"
                    title={t('wrong.title')}
                    description={t('wrong.description', { count: attempts })}
                />
                <Actions>
                    <Button size="xl" onClick={onRetry}>
                        {t('wrong.rescan')}
                    </Button>
                    <Button size="xl" variant="ghost" onClick={onRetry}>
                        {t('wrong.manual')}
                    </Button>
                </Actions>
            </>
        );
    }

    if (refusal.reason === 'code_locked') {
        return (
            <>
                <ResultPanel
                    icon={LockKeyIcon}
                    tone="danger"
                    title={t('locked.title', {
                        minutes: formatNumber(minutes, i18n.language),
                    })}
                    description={t('locked.description')}
                />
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
            </>
        );
    }

    const otherBranch = refusal.reason === 'other_branch';

    return (
        <>
            <ResultPanel
                icon={otherBranch ? HourglassIcon : CancelCircleIcon}
                tone={otherBranch ? 'warning' : 'danger'}
                title={t(
                    otherBranch
                        ? 'other_branch.title'
                        : 'not_handoverable.title',
                )}
                description={
                    otherBranch
                        ? t('other_branch.description', { branch })
                        : refusal.message
                }
            />
            {otherBranch && (
                <SummaryList
                    entries={[
                        {
                            id: 'branch',
                            label: t('rows.branch'),
                            value: branch,
                            emphasis: true,
                        },
                    ]}
                />
            )}
            <Actions>
                <Button size="xl" onClick={onClose}>
                    {t(otherBranch ? 'other_branch.ok' : 'not_handoverable.ok')}
                </Button>
            </Actions>
        </>
    );
}
