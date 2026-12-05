import type { TFunction } from 'i18next';

import { secondsBetween } from '@/hooks/use-now';
import { formatDate } from '@/lib/format';

import type { ReplacementRow, ReplacementStatus } from './types';

export const statusTones = {
    new: 'warning',
    out_of_window: 'warning',
    accepted_for_inspection: 'info',
    inspecting: 'info',
    replacement_ready: 'success',
    no_replacement: 'warning',
    replaced: 'success',
    rejected: 'danger',
    disputed: 'danger',
    escalated: 'danger',
} as const satisfies Record<ReplacementStatus, string>;

/** Waiting for the store's first answer: the 2-business-day clock runs. */
export const awaitsReply = (request: Pick<ReplacementRow, 'status'>) =>
    request.status === 'new' || request.status === 'out_of_window';

/** «يتبقى يوم للرد», «يتبقى يومان للرد» (whole days, rounded up), «انتهت مهلة الرد» at zero. */
export function replyLeft(t: TFunction, seconds: number): string {
    return seconds <= 0
        ? t('replacements:hints.reply_passed')
        : t('replacements:hints.reply_days', {
              count: Math.ceil(seconds / 86_400),
          });
}

const dayKey = (time: number) => {
    const date = new Date(time);

    return new Date(
        date.getFullYear(),
        date.getMonth(),
        date.getDate(),
    ).getTime();
};

export type DueDay = {
    key: 'today' | 'tomorrow' | 'date' | 'passed';
    date: string;
};

/** When the inspection is due: today, tomorrow, a later day («24 نوفمبر»), or already passed. */
export function inspectionDue(
    until: string,
    now: number,
    locale: string,
): DueDay {
    const date = formatDate(until, locale, { day: 'numeric', month: 'long' });

    if (secondsBetween(now, until) === 0) {
        return { key: 'passed', date };
    }

    const days = Math.round(
        (dayKey(Date.parse(until)) - dayKey(now)) / 86_400_000,
    );

    return {
        key: days <= 0 ? 'today' : days === 1 ? 'tomorrow' : 'date',
        date,
    };
}

type Hint = { text: string; tone: 'muted' | 'warning' | 'danger' };

function inspectionHint(
    t: TFunction,
    until: string | null,
    now: number,
    locale: string,
): Hint {
    if (until === null) {
        return { text: t('replacements:status.inspecting'), tone: 'muted' };
    }

    const due = inspectionDue(until, now, locale);

    return {
        text: t(`replacements:hints.inspect_${due.key}`, { date: due.date }),
        tone: due.key === 'passed' ? 'danger' : 'muted',
    };
}

/**
 * The «المشكلة» column's second line (MW-5.0): the reply time left while the store has to answer (Warning under a
 * day), the inspection deadline, the replacement's day, or for a rejection its short reason in Danger.
 */
export function problemHint(
    t: TFunction,
    request: ReplacementRow,
    now: number,
    locale: string,
): Hint {
    if (awaitsReply(request)) {
        const seconds = secondsBetween(now, request.respond_by);

        return {
            text: replyLeft(t, seconds),
            tone: seconds < 86_400 ? 'warning' : 'muted',
        };
    }

    switch (request.status) {
        case 'accepted_for_inspection':
            return {
                text: t('replacements:hints.awaiting_arrival'),
                tone: 'muted',
            };
        case 'inspecting':
            return inspectionHint(t, request.inspection_by, now, locale);
        case 'replacement_ready':
            return { text: t('replacements:hints.ready'), tone: 'muted' };
        case 'no_replacement':
            return { text: t('replacements:hints.supplier'), tone: 'muted' };
        case 'replaced':
            return {
                text: formatDate(
                    request.replaced_at ?? request.created_at,
                    locale,
                    { day: 'numeric', month: 'long' },
                ),
                tone: 'muted',
            };
        case 'escalated':
            return { text: t('replacements:hints.escalated'), tone: 'muted' };
        case 'disputed':
            return { text: t('replacements:hints.disputed'), tone: 'danger' };
        default:
            return {
                text: t(
                    `replacements:short_reasons.${request.rejection_reason ?? 'other'}`,
                ),
                tone: 'danger',
            };
    }
}
