import { DashboardSquare01Icon, File02Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { BarChart } from '@/components/chart';
import { PanelPage } from '@/components/panel-page';
import { Sparkline } from '@/components/sparkline';
import { StatCardRow } from '@/components/stat-card-row';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import {
    sampleKpis,
    sampleMonths,
    sampleTrend,
} from '@/features/kit-preview/lib/sample-composites';
import { sampleShells } from '@/features/kit-preview/lib/sample-shell';
import { formatMoney } from '@/lib/format';
import { givenName } from '@/lib/person-name';
import type { PortalKey } from '@/types';

/** A dashboard-like page for the shell frames: Panel Header, the KPI row and the annual bar chart card. */
export function ShellSampleContent({ portal }: { portal: PortalKey }) {
    const { t, i18n } = useTranslation(['kit', 'shell']);
    const { user, shell } = sampleShells[portal];

    return (
        <PanelPage
            documentTitle={false}
            title={t('shell:dashboard.greeting', {
                name: givenName(user.name),
            })}
            icon={DashboardSquare01Icon}
            description={[
                shell.context.organization,
                shell.context.branch ??
                    (shell.context.team === null
                        ? null
                        : t(`shell:context.${shell.context.team}`)),
                t('kit:sample.shell_date'),
            ]
                .filter((part) => part !== null)
                .join(' · ')}
            actions={
                <Button variant="outline">
                    <Icon icon={File02Icon} />
                    {t('kit:sample.month_report')}
                </Button>
            }
        >
            <StatCardRow
                cards={sampleKpis.map((card) => ({
                    ...card,
                    chart: (
                        <Sparkline
                            values={sampleTrend}
                            tone={card.tone ?? 'brand'}
                        />
                    ),
                }))}
            />
            <section className="flex flex-col gap-3 rounded-xl border border-shell-card-border bg-shell-card p-5">
                <h2 className="text-base font-bold text-foreground">
                    {t('kit:sample.chart_title')}
                </h2>
                <BarChart
                    label={t('kit:sample.chart_title')}
                    data={sampleMonths}
                    highlightIndex={sampleMonths.length - 1}
                    format={(value) => formatMoney(value * 1000, i18n.language)}
                />
            </section>
        </PanelPage>
    );
}
