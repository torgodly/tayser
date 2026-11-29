import { Clock01Icon, Tick02Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

import { HomeCard } from './home-card';
import type { ActivationStep } from './types';

/**
 * «خطوات التفعيل» (MW-1.0 «المتجر قيد التفعيل» 4103:43470): the four steps before the store goes live, each with its
 * state glyph (done: a check on Brand/Subtle; waiting: a clock on Surface/Subtle), its detail line and who acts
 * («تيسير شوب» or «أنت»), under a «قيد المراجعة» badge and «2 من 4 · المراجعة خلال يومي عمل».
 */
export function HomeActivationSteps({ steps }: { steps: ActivationStep[] }) {
    const { t, i18n } = useTranslation('home');
    const done = steps.filter((step) => step.done).length;

    return (
        <HomeCard
            title={t('activation.title')}
            sub={t('activation.sub', {
                done: formatNumber(done, i18n.language),
                total: formatNumber(steps.length, i18n.language),
            })}
            badge={
                <Badge tone="warning" size="sm">
                    {t('activation.badge')}
                </Badge>
            }
        >
            <ol className="flex flex-col divide-y divide-border-subtle">
                {steps.map((step) => (
                    <li
                        key={step.key}
                        className="flex items-center gap-3 py-3 first:pt-0 last:pb-0"
                    >
                        <span
                            className={cn(
                                'flex size-6 shrink-0 items-center justify-center rounded-full',
                                step.done
                                    ? 'bg-brand-subtle text-brand-subtle-foreground'
                                    : 'bg-subtle text-icon-secondary',
                            )}
                        >
                            <Icon
                                icon={step.done ? Tick02Icon : Clock01Icon}
                                size={14}
                            />
                            <span className="sr-only">
                                {t(
                                    step.done
                                        ? 'activation.done'
                                        : 'activation.waiting',
                                )}
                            </span>
                        </span>
                        <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                            <span className="text-sm font-bold text-foreground">
                                {t(`activation.steps.${step.key}.title`)}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                {t(`activation.steps.${step.key}.detail`, {
                                    ...step.details,
                                    context: step.done ? 'done' : 'waiting',
                                })}
                            </span>
                        </span>
                        <span className="shrink-0 text-2xs text-muted-foreground">
                            {t(`activation.by.${step.by}`)}
                        </span>
                    </li>
                ))}
            </ol>
        </HomeCard>
    );
}
