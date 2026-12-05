import {
    Invoice01Icon,
    Mail01Icon,
    Menu01Icon,
    PackageIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { FocusCard } from '@/components/focus-card';
import { formatAmount } from '@/lib/format';

import { installmentCount } from './installment-text';
import type { InstallmentTab, InstallmentsPayload } from './types';

/**
 * In Figma's reading order (4176:79953, RTL): «متوقعة» at the inline start, then «محاولة ثانية», «محصّلة» and
 * «نُقلت لآخر الخطة» at the inline end.
 */
const cards = [
    { tab: 'expected', icon: Mail01Icon, tone: 'info' },
    { tab: 'second_attempt', icon: Invoice01Icon, tone: 'warning' },
    { tab: 'collected', icon: PackageIcon, tone: undefined },
    { tab: 'moved_to_end', icon: Menu01Icon, tone: undefined },
] as const;

/**
 * The MW-6.0 KPI strip: the month's amounts in whole dinars over their installment counts. The cards double as the
 * list's tabs (the selected one framed, 4176:80427); pressing it again shows the whole month.
 */
export function InstallmentKpis({
    summary,
    tab,
    onTab,
}: {
    summary: InstallmentsPayload['summary'];
    tab: InstallmentTab | null;
    onTab: (tab: InstallmentTab | null) => void;
}) {
    const { t, i18n } = useTranslation('installments');

    return (
        <div
            role="group"
            aria-label={t('kpis.label')}
            className="grid grid-cols-2 gap-3 xl:grid-cols-4"
        >
            {cards.map((card) => (
                <FocusCard
                    key={card.tab}
                    icon={card.icon}
                    tone={card.tone}
                    label={t(`kpis.${card.tab}`)}
                    value={formatAmount(
                        summary[card.tab].amount,
                        i18n.language,
                        {
                            decimals: 0,
                        },
                    )}
                    sub={installmentCount(
                        t,
                        summary[card.tab].count,
                        i18n.language,
                    )}
                    selected={tab === card.tab}
                    frameOnly
                    onSelect={() => onTab(tab === card.tab ? null : card.tab)}
                />
            ))}
        </div>
    );
}
