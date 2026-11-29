import { useTranslation } from 'react-i18next';

import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

const TOTAL = 8;

/**
 * Step Bar · 8 (4105:24034): the step's name (Body/MD/Bold) and «N من 8» (Body/SM/Medium, Text/Tertiary) over
 * eight 4 px segments (gap 4, radius 2): Background/Brand up to the current step, Background/Muted after it.
 */
export function StepBar({ step }: { step: number }) {
    const { t, i18n } = useTranslation('onboarding');
    const label = t(`steps.${step}`);

    return (
        <div className="flex w-full flex-col gap-2">
            <div className="flex items-center justify-between gap-2">
                <p className="text-sm font-bold text-foreground">{label}</p>
                <p className="text-xs font-medium text-muted-foreground">
                    {t('step_of', {
                        step: formatNumber(step, i18n.language),
                        total: formatNumber(TOTAL, i18n.language),
                    })}
                </p>
            </div>
            <div
                role="progressbar"
                aria-label={label}
                aria-valuemin={1}
                aria-valuemax={TOTAL}
                aria-valuenow={step}
                aria-valuetext={t('step_of', { step, total: TOTAL })}
                className="flex w-full gap-1"
            >
                {Array.from({ length: TOTAL }, (_, index) => (
                    <span
                        key={index}
                        className={cn(
                            'h-1 flex-1 rounded-[2px]',
                            index < step ? 'bg-primary' : 'bg-muted',
                        )}
                    />
                ))}
            </div>
        </div>
    );
}
