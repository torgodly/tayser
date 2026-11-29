import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import {
    Alert,
    AlertActions,
    AlertDescription,
    AlertTitle,
    alertActionVariants,
} from '@/components/ui/alert';
import { formatList, formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { HomeCard } from './home-card';
import type { HomeTask } from './types';

const tones = {
    awaiting_reply: 'warning',
    installments_retrying: 'info',
    running_low: 'danger',
} as const;

const hrefs = {
    awaiting_reply: () => merchant.orders.url({ query: { status: 'new' } }),
    installments_retrying: () => merchant.installments.url(),
    running_low: () => merchant.products.url({ query: { stock: 'low' } }),
} as const;

/**
 * «يحتاج إجراء» (MW-1.0 4103:40214): one alert per kind of task, in the tone of its urgency: orders waiting for a
 * reply with their references and the 24-hour deadline (warning), installments in their second attempt (info) and
 * products running low (danger), each opening its page.
 */
export function HomeTasks({ tasks }: { tasks: HomeTask[] }) {
    const { t, i18n } = useTranslation('home');
    const total = tasks.length;

    return (
        <HomeCard
            title={t('tasks.title')}
            sub={t('tasks.count', { count: total })}
            className="gap-2.5"
        >
            {total === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('tasks.empty')}
                </p>
            ) : (
                tasks.map((task) => (
                    <Alert key={task.key} tone={tones[task.key]}>
                        <AlertTitle>
                            {t(`tasks.${task.key}.title`, {
                                count: task.count,
                                formattedCount: formatNumber(
                                    task.count,
                                    i18n.language,
                                ),
                            })}
                        </AlertTitle>
                        <AlertDescription>
                            {t(`tasks.${task.key}.description`, {
                                references: formatList(
                                    task.references,
                                    i18n.language,
                                ),
                            })}
                        </AlertDescription>
                        <AlertActions>
                            <Link
                                href={hrefs[task.key]()}
                                className={alertActionVariants({
                                    variant: 'secondary',
                                })}
                            >
                                {t('tasks.open')}
                            </Link>
                        </AlertActions>
                    </Alert>
                ))
            )}
        </HomeCard>
    );
}
