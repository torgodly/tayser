import { MoreHorizontalIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { IconButton } from '@/components/icon-button';
import { Sparkline } from '@/components/sparkline';
import { StatCard } from '@/components/stat-card';
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardHeading,
    CardTitle,
} from '@/components/ui/card';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const cardStates = ['default', 'interactive', 'selected'] as const;
const tones = ['brand', 'warning', 'info', 'danger'] as const;
const trend = [18, 22, 17, 24, 20, 26, 19, 23, 15, 12, 16, 14, 11, 9];

/** Card (326:26: Default, Interactive, Selected) and KPI Card · Shell (470:393) in four tones. */
export function CardsPreview() {
    const { t } = useTranslation('kit');

    return (
        <>
            <PreviewSection
                id="cards"
                title={t('sections.cards')}
                figmaNode="326:26"
            >
                <PreviewRow label="default · interactive · selected">
                    {cardStates.map((state) => (
                        <Card
                            key={state}
                            state={state}
                            className="w-80"
                            tabIndex={state === 'interactive' ? 0 : undefined}
                        >
                            <CardHeader>
                                <CardHeading>
                                    <CardTitle>
                                        {t('sample.card_title')}
                                    </CardTitle>
                                </CardHeading>
                                <CardAction>
                                    <IconButton
                                        icon={MoreHorizontalIcon}
                                        label={t('sample.more')}
                                        size="sm"
                                        className="relative size-5 after:absolute after:-inset-0.5 [&_svg:not([class*='size-'])]:size-5"
                                    />
                                </CardAction>
                            </CardHeader>
                            <CardContent className="flex h-15 items-center justify-center rounded-md bg-subtle text-xs text-muted-foreground">
                                {t('sample.card_content')}
                            </CardContent>
                        </Card>
                    ))}
                </PreviewRow>
            </PreviewSection>
            <PreviewSection
                id="stat-cards"
                title={t('sections.stat_cards')}
                figmaNode="470:393"
            >
                <div className="grid grid-cols-4 gap-4">
                    {tones.map((tone) => (
                        <StatCard
                            key={tone}
                            tone={tone}
                            label={t('sample.kpi_label')}
                            sub={t('sample.kpi_sub')}
                            value="1,284,500"
                            decimals=".00"
                            delta="+12.4%"
                            tail={t('sample.kpi_tail')}
                            chart={<Sparkline values={trend} tone={tone} />}
                        />
                    ))}
                </div>
            </PreviewSection>
        </>
    );
}
