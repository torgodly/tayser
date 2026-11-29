import { useTranslation } from 'react-i18next';

import { AreaChart, BarChart, DonutChart } from '@/components/chart';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';
import {
    sampleMonths,
    sampleSplit,
} from '@/features/kit-preview/lib/sample-composites';
import { formatMoney } from '@/lib/format';

const tones = ['brand', 'info', 'warning'] as const;

/** Charts (557:63454) on recharts, lazy-loaded: bar (tone × highlight), area and line (tones), donut; RTL time axis. */
export function ChartsPreview() {
    const { t, i18n } = useTranslation('kit');
    const money = (value: number) => formatMoney(value * 1000, i18n.language);

    return (
        <PreviewSection
            id="charts"
            title={t('sections.charts')}
            figmaNode="557:63454"
        >
            <div className="grid gap-6 lg:grid-cols-2">
                {tones.map((tone) => (
                    <PreviewRow key={tone} label={`bar · ${tone} · highlight`}>
                        <BarChart
                            className="w-full"
                            label={t('sample.chart_title')}
                            data={sampleMonths}
                            tone={tone}
                            highlightIndex={sampleMonths.length - 1}
                            format={money}
                        />
                    </PreviewRow>
                ))}
                <PreviewRow label="area · brand">
                    <AreaChart
                        className="w-full"
                        label={t('sample.chart_title')}
                        data={sampleMonths}
                        format={money}
                    />
                </PreviewRow>
                <PreviewRow label="line · info">
                    <AreaChart
                        className="w-full"
                        label={t('sample.chart_title')}
                        data={sampleMonths}
                        tone="info"
                        line
                        format={money}
                    />
                </PreviewRow>
                <PreviewRow label="donut · parts of a whole">
                    <DonutChart
                        className="w-60"
                        label={t('sample.split_title')}
                        data={sampleSplit}
                    />
                </PreviewRow>
            </div>
        </PreviewSection>
    );
}
