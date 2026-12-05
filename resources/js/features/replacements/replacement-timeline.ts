import type { TFunction } from 'i18next';

import type { TimelineEvent } from '@/components/timeline';
import { formatDate, formatRelativeDateTime } from '@/lib/format';

import { awaitsReply, replyLeft } from './replacement-status';
import type { ReplacementDetails } from './types';

type Event = TimelineEvent;

const at = (value: string | null, locale: string) =>
    value === null ? undefined : formatRelativeDateTime(value, locale);

/** The second stage: the store's answer (time left while it waits), the escalation, or an early rejection. */
function replyStage(
    t: TFunction,
    request: ReplacementDetails,
    seconds: number,
    locale: string,
): Event {
    const k = 'replacements:panel.timeline';

    if (awaitsReply(request)) {
        return {
            title: t(`${k}.reply`),
            time: replyLeft(t, seconds),
            state: 'current',
        };
    }

    if (request.accepted_at !== null) {
        return {
            title: t(`${k}.accepted`),
            time: at(request.accepted_at, locale),
            state: 'done',
        };
    }

    if (request.escalated_at !== null) {
        return {
            title: t(`${k}.escalated`),
            time: at(request.escalated_at, locale),
            state: request.status === 'escalated' ? 'current' : 'done',
        };
    }

    return {
        title: t(`${k}.rejected_early`),
        time: at(request.decided_at, locale),
        state: 'done',
    };
}

/** The third stage: receiving and inspecting the product (its deadline while due), or the inspection's verdict. */
function inspectStage(
    t: TFunction,
    request: ReplacementDetails,
    until: string | undefined,
    locale: string,
): Event {
    const k = 'replacements:panel.timeline';

    switch (request.status) {
        case 'accepted_for_inspection':
            return {
                title: t(`${k}.inspect`),
                time: t(`${k}.within_days`),
                state: 'current',
            };
        case 'inspecting':
            return { title: t(`${k}.inspect`), time: until, state: 'current' };
        case 'replacement_ready':
        case 'no_replacement':
        case 'replaced':
            return {
                title: t(`${k}.confirmed`),
                time: at(request.decided_at, locale),
                state: 'done',
            };
        case 'rejected':
        case 'disputed':
            return {
                title: t(`${k}.rejected`),
                time: at(request.decided_at, locale),
                state: 'done',
            };
        default:
            return {
                title: t(`${k}.inspect`),
                time: t(`${k}.within_days`),
                state: 'upcoming',
            };
    }
}

/** The last stage: the handover by the pickup code, or after a rejection the customer's dispute and Tayser's ruling. */
function lastStages(
    t: TFunction,
    request: ReplacementDetails,
    locale: string,
): Event[] {
    const k = 'replacements:panel.timeline';
    const day = (value: string) =>
        formatDate(value, locale, { day: 'numeric', month: 'long' });

    if (request.status === 'rejected' || request.status === 'disputed') {
        const dispute: Event =
            request.disputed_at !== null
                ? {
                      title: t(`${k}.dispute`),
                      time: at(request.disputed_at, locale),
                      state: request.status === 'disputed' ? 'current' : 'done',
                  }
                : {
                      title: t(`${k}.dispute`),
                      time:
                          request.dispute_by === null
                              ? undefined
                              : t(`${k}.dispute_until`, {
                                    date: day(request.dispute_by),
                                }),
                      state: request.dispute_by === null ? 'done' : 'upcoming',
                  };

        return request.arbitrated_at === null
            ? [dispute]
            : [
                  dispute,
                  {
                      title: t(`${k}.arbitration`),
                      time: at(request.arbitrated_at, locale),
                      state: 'done',
                  },
              ];
    }

    const state =
        request.status === 'replaced'
            ? 'done'
            : ['replacement_ready', 'no_replacement'].includes(request.status)
              ? 'current'
              : 'upcoming';
    const time =
        request.status === 'replaced'
            ? at(request.replaced_at, locale)
            : request.status === 'no_replacement' &&
                request.supplier_ordered_at !== null
              ? t(`${k}.supplier`, { date: day(request.supplier_ordered_at) })
              : t(`${k}.same_product`);

    return [{ title: t(`${k}.handover`), time, state }];
}

/**
 * «مراحل الطلب» (MW-5.1): the customer's request, the store's answer, receiving and inspecting the product, and the
 * replacement's handover by the pickup code (or, after a rejection, the dispute and Tayser's ruling).
 */
export function replacementTimeline(
    t: TFunction,
    request: ReplacementDetails,
    seconds: number,
    until: string | undefined,
    locale: string,
): Event[] {
    const requested: Event = {
        title: t('replacements:panel.timeline.requested'),
        time: at(request.created_at, locale),
        state: 'done',
    };
    const reply = replyStage(t, request, seconds, locale);
    const early =
        request.accepted_at === null &&
        ['rejected', 'disputed'].includes(request.status);

    return early
        ? [requested, reply, ...lastStages(t, request, locale)]
        : [
              requested,
              reply,
              inspectStage(t, request, until, locale),
              ...lastStages(t, request, locale),
          ];
}
