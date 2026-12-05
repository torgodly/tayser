import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { SummaryList } from '@/components/summary-list';
import { Timeline } from '@/components/timeline';
import { secondsBetween, useNow } from '@/hooks/use-now';

import {
    ReplacementPanelActions,
    type PanelStep,
} from './replacement-panel-actions';
import { ReplacementPanelHeading } from './replacement-panel-heading';
import { ReplacementPhotos } from './replacement-photos';
import { ReplacementProductCard } from './replacement-product-card';
import { awaitsReply, inspectionDue, replyLeft } from './replacement-status';
import { replacementSummary } from './replacement-summary';
import { replacementTimeline } from './replacement-timeline';
import type { ReplacementDetails } from './types';

/**
 * The request's side panel (MW-5.1 Drawer, 480 at the inline end, p24 gap16): the reference and close, the heading,
 * the product the customer received, the photos, the details box, «مراحل الطلب» and the decision bar. The reply and
 * inspection deadlines follow the shared minute clock; once the reply's 2 business days passed the decisions turn off
 * (the server refuses them too).
 */
export function ReplacementPanel({
    request,
    open,
    onClose,
    onStep,
}: {
    request: ReplacementDetails;
    open: boolean;
    onClose: () => void;
    onStep: (step: PanelStep) => void;
}) {
    const { t, i18n } = useTranslation('replacements');
    const now = useNow();
    const waiting = awaitsReply(request);
    const seconds = waiting ? secondsBetween(now, request.respond_by) : 0;
    const due =
        request.status === 'inspecting' && request.inspection_by !== null
            ? inspectionDue(request.inspection_by, now, i18n.language)
            : null;
    const until =
        due === null
            ? undefined
            : t(`panel.until.${due.key}`, { date: due.date });

    return (
        <DetailSheet
            title={request.reference}
            variant="flow"
            open={open}
            onOpenChange={(next) => !next && onClose()}
            focusTitle
            footerClassName="flex-col items-stretch gap-2.5 border-t-0 pt-3 pb-6"
            actions={
                <ReplacementPanelActions
                    request={request}
                    deadlinePassed={waiting && seconds === 0}
                    onStep={onStep}
                    onBack={onClose}
                />
            }
        >
            <ReplacementPanelHeading
                request={request}
                left={waiting ? replyLeft(t, seconds) : (until ?? '')}
            />
            <ReplacementProductCard request={request} />
            <ReplacementPhotos photos={request.photos} />
            <SummaryList
                entries={replacementSummary(t, request, i18n.language)}
            />
            <section className="flex flex-col">
                <h3 className="pt-4 pb-2 text-lg font-bold text-foreground">
                    {t('panel.timeline.title')}
                </h3>
                <Timeline
                    events={replacementTimeline(
                        t,
                        request,
                        seconds,
                        until,
                        i18n.language,
                    )}
                />
            </section>
        </DetailSheet>
    );
}
