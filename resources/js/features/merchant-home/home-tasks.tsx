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
    installments_not_deducted: 'info',
    running_low: 'danger',
} as const;

const hrefs = {
    awaiting_reply: () => merchant.orders.url({ query: { status: 'new' } }),
} as const;

/**
 * «يحتاج إجراء» (MW-1.0 4103:40214): one alert per kind of task, in the tone of its urgency: orders waiting for a
 * reply with their references and the 24-hour deadline (warning), this month's installments not deducted at the
 * first attempt (info, the first one's customer and order) and products running low (danger, the first one's stock). As drawn, only the orders waiting for a reply carry «افتح» (named for screen readers).
 * A list, not live regions: the tasks are content, not announcements.
 */
export function HomeTasks({ tasks }: { tasks: HomeTask[] }) {
    const { t, i18n } = useTranslation('home');
    const total = tasks.length;

    return (
        <HomeCard
            title={t('tasks.title')}
            sub={t('tasks.count', { count: total })}
            tour="tasks"
            className="w-full gap-2.5"
        >
            {total === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('tasks.empty')}
                </p>
            ) : (
                <ul className="flex flex-col gap-2.5">
                    {tasks.map((task) => (
                        <li key={task.key}>
                            <Alert tone={tones[task.key]} role={undefined}>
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
                                    {task.stock
                                        ? t('tasks.running_low.stock', {
                                              count: task.stock.available,
                                              available: formatNumber(
                                                  task.stock.available,
                                                  i18n.language,
                                              ),
                                              reserved: formatNumber(
                                                  task.stock.reserved,
                                                  i18n.language,
                                              ),
                                              product: task.stock.product,
                                          })
                                        : t(`tasks.${task.key}.description`, {
                                              references: formatList(
                                                  task.references,
                                                  i18n.language,
                                              ),
                                          })}
                                </AlertDescription>
                                {task.key === 'awaiting_reply' && (
                                    <AlertActions>
                                        <Link
                                            href={hrefs[task.key]()}
                                            aria-label={t('tasks.open_label', {
                                                title: t(
                                                    `tasks.${task.key}.title`,
                                                    {
                                                        count: task.count,
                                                    },
                                                ),
                                            })}
                                            className={alertActionVariants({
                                                variant: 'secondary',
                                            })}
                                        >
                                            {t('tasks.open')}
                                        </Link>
                                    </AlertActions>
                                )}
                            </Alert>
                        </li>
                    ))}
                </ul>
            )}
        </HomeCard>
    );
}
