import { useTranslation } from 'react-i18next';

import { InstallmentPlanCard } from '@/components/installment-plan-card';
import { InstallmentRow } from '@/components/installment-row';
import { PricePair } from '@/components/price-pair';
import { StatusBadge } from '@/components/status-badge';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const rows = [
    { status: 'paid', number: 3, date: '22 سبتمبر 2026', note: 'مدفوع' },
    {
        status: 'due_soon',
        number: 4,
        date: '22 أكتوبر 2026',
        note: 'بعد 3 أيام',
    },
    { status: 'upcoming', number: 5, date: '22 نوفمبر 2026', note: 'قادم' },
    {
        status: 'overdue',
        number: 2,
        date: '22 أغسطس 2026',
        note: 'متأخر 5 أيام',
    },
] as const;

/** Kit · Installments (334:136), web variants: Installment Row ×4, Price Pair (cash on/off) and the plan card. */
export function InstallmentsPreview() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="installments"
            title={t('sections.installments')}
            figmaNode="334:136"
        >
            <div className="flex flex-wrap items-start gap-8">
                <PreviewRow label="installment row · 334:212">
                    <div
                        data-kit-sample="installment-rows"
                        className="flex w-89.5 flex-col"
                    >
                        {rows.map((row) => (
                            <InstallmentRow
                                key={row.status}
                                {...row}
                                total={12}
                                dirham={375_000}
                            />
                        ))}
                    </div>
                </PreviewRow>
                <div className="flex flex-col gap-4">
                    <PreviewRow label="price pair · cash on · 4010:1653">
                        <PricePair
                            className="w-89.5"
                            cashDirham={3_960_000}
                            monthlyDirham={375_000}
                            months={12}
                            totalDirham={4_500_000}
                        />
                    </PreviewRow>
                    <PreviewRow label="price pair · cash off · 4010:1662">
                        <PricePair
                            className="w-89.5"
                            monthlyDirham={375_000}
                            months={12}
                            totalDirham={4_500_000}
                        />
                    </PreviewRow>
                </div>
                <PreviewRow label="installment plan card">
                    <InstallmentPlanCard
                        className="w-100"
                        title="غسالة LG 9 كيلو"
                        subtitle="PL-2041 · سالم الورفلي"
                        status={
                            <StatusBadge
                                domain="installment_plan_status"
                                status="active"
                            />
                        }
                        monthlyDirham={375_000}
                        months={12}
                        paid={3}
                        remainingDirham={3_375_000}
                    >
                        <InstallmentRow
                            status="due_soon"
                            number={4}
                            total={12}
                            date="22 أكتوبر 2026"
                            dirham={375_000}
                            note="بعد 3 أيام"
                        />
                        <InstallmentRow
                            status="upcoming"
                            number={5}
                            total={12}
                            date="22 نوفمبر 2026"
                            dirham={375_000}
                            note="قادم"
                            className="border-b-0"
                        />
                    </InstallmentPlanCard>
                </PreviewRow>
            </div>
        </PreviewSection>
    );
}
