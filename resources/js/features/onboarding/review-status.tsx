import { useTranslation } from 'react-i18next';

import { Timeline } from '@/components/timeline';
import { StatusHead } from '@/features/onboarding/status-head';
import type { Application } from '@/features/onboarding/types';
import { formatDate, formatDateTime } from '@/lib/format';

/**
 * MW-0.6 «حالة الطلب · قيد المراجعة» (4107:17093): the expected answer date and the next steps on the Timeline;
 * followed from any device with the same phone.
 */
export function ReviewStatus({ application }: { application: Application }) {
    const { t, i18n } = useTranslation('onboarding');
    const date = (value: string | null, options: Intl.DateTimeFormatOptions) =>
        value === null ? '' : formatDate(value, i18n.language, options);

    return (
        <>
            <StatusHead
                tone="warning"
                tag={t('status.submitted_tag')}
                title={t('status.submitted_title')}
                description={t('status.submitted_description', {
                    reference: application.reference,
                })}
            />
            <Timeline
                className="w-full"
                events={[
                    {
                        title: t('status.received'),
                        time:
                            application.submitted_at === null
                                ? ''
                                : formatDateTime(
                                      application.submitted_at,
                                      i18n.language,
                                  ),
                        state: 'done',
                    },
                    {
                        title: t('status.reviewing'),
                        time: t('status.expected_by', {
                            date: date(application.review_due_at, {
                                day: 'numeric',
                                month: 'long',
                            }),
                        }),
                        state: 'current',
                    },
                    {
                        title: t('status.agreement'),
                        time: t('status.after_approval'),
                        state: 'upcoming',
                    },
                    {
                        title: t('status.activation'),
                        time: t('status.activation_time'),
                        state: 'upcoming',
                    },
                ]}
            />
        </>
    );
}
