import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { Button } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';

import { ExplainerSketch } from './explainer-sketch';

const points = ['kpis', 'tasks', 'split'] as const;
const questions = ['no_reply', 'transfer_day', 'price_change'] as const;

/**
 * «شرح الصفحة» for the home (MW-1.0 4103:43547), opened by the rail's «؟»: a drawer at the inline end with three
 * numbered points (Surface/Subtle cards, a small sketch at the end), the common questions, «أعد عرض الجولة» and
 * «فهمت».
 */
export function HomeExplainer({
    open,
    onOpenChange,
    onReplayTour,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onReplayTour: () => void;
}) {
    const { t, i18n } = useTranslation('home');

    return (
        <DetailSheet
            variant="flow"
            eyebrow={t('explainer.eyebrow')}
            title={t('explainer.title')}
            open={open}
            onOpenChange={onOpenChange}
            actions={
                <div className="flex w-full flex-col items-start gap-3">
                    <button
                        type="button"
                        onClick={onReplayTour}
                        className="rounded-xs text-xs font-bold text-brand-subtle-foreground outline-none hover:underline focus-visible:shadow-focus"
                    >
                        {t('explainer.replay')}
                    </button>
                    <Button
                        size="xl"
                        className="w-full"
                        onClick={() => onOpenChange(false)}
                    >
                        {t('explainer.got_it')}
                    </Button>
                </div>
            }
        >
            <ol className="flex flex-col gap-3">
                {points.map((point, index) => (
                    <li
                        key={point}
                        className="flex items-stretch gap-3 overflow-hidden rounded-xl bg-subtle"
                    >
                        <div className="flex flex-1 flex-col gap-1 py-3 ps-4">
                            <span className="text-lg font-bold text-foreground-secondary">
                                {formatNumber(index + 1, i18n.language)}
                            </span>
                            <p className="text-sm text-foreground">
                                {t(`explainer.points.${point}`)}
                            </p>
                        </div>
                        <ExplainerSketch kind={point} />
                    </li>
                ))}
            </ol>
            <section
                aria-label={t('explainer.faq')}
                className="flex flex-col gap-2.5 rounded-xl bg-subtle p-4"
            >
                <h3 className="text-sm font-bold text-foreground">
                    {t('explainer.faq')}
                </h3>
                <ul className="flex list-inside list-disc flex-col gap-2 text-xs text-foreground-secondary">
                    {questions.map((question) => (
                        <li key={question}>
                            {t(`explainer.questions.${question}`)}
                        </li>
                    ))}
                </ul>
            </section>
        </DetailSheet>
    );
}
