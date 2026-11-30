import { Cancel01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

import { tourPlacement } from './tour-placement';
import { TourSpotlight } from './tour-spotlight';
import { useTourTarget } from './use-tour-target';

const steps = [
    { key: 'tasks', target: '[data-tour=tasks]' },
    { key: 'help', target: '[data-tour=help]' },
] as const;

/**
 * The home tour (MW-1.0 «جولة 1 من 2» 4103:43398 and «جولة 2 من 2» 4103:43629): the page dims, the step's target is
 * lifted in a white frame (padding 8, radius 20), and a brand-outlined card beside it explains it, with the step
 * count, dots, «التالي» / «ابدأ» and «تخطّي الجولة». Focus stays inside and Escape skips the tour; the page still scrolls under it (a tall target at 768).
 */
export function HomeTour({
    step,
    onStep,
    onFinish,
}: {
    step: number | null;
    onStep: (step: number) => void;
    onFinish: () => void;
}) {
    const { t, i18n } = useTranslation('home');
    const current = step === null ? undefined : steps[step];
    const rect = useTourTarget(current?.target ?? null);
    const last = step === steps.length - 1;
    const place = tourPlacement(rect);

    if (current === undefined || step === null) {
        return null;
    }

    return (
        <Dialog
            open
            modal="trap-focus"
            onOpenChange={(open) => !open && onFinish()}
        >
            {rect !== null && <TourSpotlight rect={rect} />}
            <DialogContent
                showCloseButton={false}
                overlayClassName={rect === null ? undefined : 'bg-transparent'}
                style={place}
                className={cn(
                    'z-60 w-79 gap-2 rounded-xl border border-primary p-4 shadow-xl',
                    rect !== null &&
                        'start-auto top-auto translate-x-0! translate-y-0!',
                )}
            >
                <div className="flex items-center justify-between">
                    <p className="text-xs font-bold text-brand-subtle-foreground">
                        {t('tour.step', {
                            current: formatNumber(step + 1, i18n.language),
                            total: formatNumber(steps.length, i18n.language),
                        })}
                    </p>
                    <DialogClose
                        render={
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label={t('tour.skip')}
                            />
                        }
                    >
                        <Icon icon={Cancel01Icon} size={14} />
                    </DialogClose>
                </div>
                <DialogTitle className="text-lg font-bold">
                    {t(`tour.${current.key}.title`)}
                </DialogTitle>
                <DialogDescription className="text-sm text-foreground-secondary">
                    {t(`tour.${current.key}.body`)}
                </DialogDescription>
                <div className="flex items-center gap-2 pt-2">
                    <span aria-hidden="true" className="flex flex-1 gap-1">
                        {steps.map((each, index) => (
                            <span
                                key={each.key}
                                className={cn(
                                    'h-1.5 rounded-full',
                                    index === step
                                        ? 'w-4 bg-primary'
                                        : 'w-1.5 bg-border-strong',
                                )}
                            />
                        ))}
                    </span>
                    <Button
                        size="sm"
                        onClick={() => (last ? onFinish() : onStep(step + 1))}
                    >
                        {t(last ? 'tour.start' : 'tour.next')}
                    </Button>
                    <Button size="sm" variant="ghost" onClick={onFinish}>
                        {t('tour.skip')}
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
