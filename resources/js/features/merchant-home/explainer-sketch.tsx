import { useTranslation } from 'react-i18next';

import { cn } from '@/lib/utils';

const bar = 'h-1 rounded-full bg-border-strong';

/**
 * The small decorative sketches of «شرح الصفحة» (4103:43547), on a Surface card at each point's inline end: the KPI
 * chips and a slider, the deadline-ordered list, and the plan-length pills.
 */
export function ExplainerSketch({
    kind,
}: {
    kind: 'kpis' | 'tasks' | 'split';
}) {
    const { t } = useTranslation('home');

    return (
        <div
            aria-hidden="true"
            className="flex w-26 shrink-0 flex-col justify-center gap-2 rounded-s-xl bg-surface px-3"
        >
            {kind === 'kpis' && (
                <>
                    <span className="self-end rounded-full bg-primary px-2 py-0.5 text-2xs font-bold text-primary-foreground">
                        {t('explainer.sketch_rounds')}
                    </span>
                    <span className="flex gap-1.5">
                        <span className="h-2.5 flex-1 rounded-full border border-border-strong" />
                        <span className="h-2.5 flex-1 rounded-full border border-border-strong" />
                    </span>
                    <span className="flex items-center">
                        <span className="size-2.5 rounded-full border-2 border-primary" />
                        <span className="h-0.5 flex-1 bg-primary" />
                        <span className="size-2.5 rounded-full border-2 border-primary" />
                    </span>
                </>
            )}
            {kind === 'tasks' &&
                ['bg-foreground', 'bg-foreground', 'bg-border-strong'].map(
                    (tone, index) => (
                        <span key={index} className="flex items-center gap-1.5">
                            <span className={cn(bar, 'flex-1', tone)} />
                            <span
                                className={cn(
                                    'size-2.5 rounded-full',
                                    index < 2 ? 'bg-primary' : 'bg-warning',
                                )}
                            />
                        </span>
                    ),
                )}
            {kind === 'split' && (
                <>
                    <span className={cn(bar, 'w-14')} />
                    <span className="text-2xs text-muted-foreground">
                        {t('explainer.sketch_plan')}
                    </span>
                    <span className="flex gap-1">
                        {['3', '6', '12', '24'].map((months) => (
                            <span
                                key={months}
                                className={cn(
                                    'rounded-full border px-1.5 text-2xs font-bold',
                                    months === '12'
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'border-border-strong text-foreground',
                                )}
                            >
                                {months}
                            </span>
                        ))}
                    </span>
                </>
            )}
        </div>
    );
}
