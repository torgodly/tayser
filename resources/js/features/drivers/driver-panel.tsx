import { UserIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatDate } from '@/lib/format';

import type { DriverStep } from './driver-columns';
import { driverSummary } from './driver-summary';
import type { DriverDetails } from './types';

/**
 * «تفاصيل سائق» (MW-4.4 4160:68685, the inline-end panel): the person glyph, the name, «سيارة صغيرة · فرع قرجي · أُضيف 2
 * سبتمبر 2026», the details, then «تسوية الفرق» (while a difference is open), «تعديل البيانات» and «إيقاف السائق» in
 * Danger (or «إعادة تفعيل السائق»).
 */
export function DriverPanel({
    driver,
    open,
    onClose,
    onStep,
}: {
    driver: DriverDetails;
    open: boolean;
    onClose: () => void;
    onStep: (step: DriverStep) => void;
}) {
    const { t, i18n } = useTranslation('drivers');
    const active = driver.status === 'active';
    const meta = [
        driver.vehicle,
        driver.branch.name,
        t('panel.added', {
            date: formatDate(driver.created_at, i18n.language, {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            }),
        }),
    ];

    return (
        <DetailSheet
            title={driver.short_name}
            variant="flow"
            open={open}
            onOpenChange={(next) => !next && onClose()}
            focusTitle
            footerClassName="flex-col items-stretch gap-2.5 border-t-0 pt-3 pb-6"
            actions={
                <>
                    {(driver.cash_shortfall > 0 || driver.cash_surplus > 0) && (
                        <Button size="xl" onClick={() => onStep('settle')}>
                            {t('panel.settle')}
                        </Button>
                    )}
                    <Button
                        size="xl"
                        variant="ghost"
                        onClick={() => onStep('edit')}
                    >
                        {t('panel.edit')}
                    </Button>
                    <Button
                        size="xl"
                        variant="ghost"
                        className={
                            active ? 'text-destructive-subtle-foreground' : ''
                        }
                        onClick={() =>
                            onStep(active ? 'suspend' : 'reactivate')
                        }
                    >
                        {t(active ? 'panel.suspend' : 'panel.reactivate')}
                    </Button>
                </>
            }
        >
            <div className="flex flex-col items-center gap-3 pt-20 text-center">
                <span
                    aria-hidden="true"
                    className="flex size-22 items-center justify-center rounded-full bg-brand-subtle text-icon-brand"
                >
                    <Icon icon={UserIcon} className="size-10" />
                </span>
                <p
                    data-step-focus=""
                    tabIndex={-1}
                    className="text-2xl font-bold text-foreground outline-none"
                >
                    {driver.short_name}
                </p>
                <p className="text-sm text-foreground-secondary">
                    {meta.filter((part) => part !== null).join(' · ')}
                </p>
            </div>
            <SummaryList entries={driverSummary(t, driver, i18n.language)} />
        </DetailSheet>
    );
}
