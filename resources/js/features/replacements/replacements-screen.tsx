import { DashboardSquare01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { OfflineRetryDialog } from '@/components/offline-retry-dialog';
import { PanelPage } from '@/components/panel-page';

import { ReplacementDialogs, WINDOWED_STATES } from './replacement-dialogs';
import { ReplacementKpis } from './replacement-kpis';
import { ReplacementPanel } from './replacement-panel';
import type { ReplacementRowAction } from './replacement-row-actions';
import { ReplacementsHeaderActions } from './replacements-header-actions';
import { ReplacementsTable } from './replacements-table';
import type { ReplacementRow, ReplacementsPageProps } from './types';
import { useReplacementFilters } from './use-replacement-filters';
import { useReplacementFlow, type StepName } from './use-replacement-flow';
import { useReplacementsUrl } from './use-replacements-url';

const rowSteps: Partial<Record<ReplacementRowAction, StepName>> = {
    accept: 'method',
    reject: 'reasons',
    handover: 'handover',
};

/**
 * «الاستبدال» (MW-5.0): the header («سياسة الاستبدال», «تصدير»), the KPI tabs and the table. A row opens its side
 * panel (MW-5.1), or for an out-of-window, escalated or disputed request its window (MW-5.4); decisions open over it
 * (MW-5.2, MW-5.3).
 */
export function ReplacementsScreen({ page }: { page: ReplacementsPageProps }) {
    const { t } = useTranslation('replacements');
    const url = useReplacementsUrl();
    const flow = useReplacementFlow();
    const filters = useReplacementFilters(page);
    const request = page.request;
    const panelOpen =
        request !== null &&
        flow.result === null &&
        !WINDOWED_STATES.includes(request.status);
    const onAction = (action: ReplacementRowAction, row: ReplacementRow) => {
        const step = rowSteps[action];

        if (step !== undefined) {
            flow.setStep({ name: step, request: row.public_id });
        }

        url.openRequest(row.public_id);
    };

    return (
        <PanelPage
            title={t('title')}
            icon={DashboardSquare01Icon}
            description={t('description')}
            actions={<ReplacementsHeaderActions query={filters.query} />}
        >
            <ReplacementKpis
                counts={page.counts}
                tab={page.filters.status}
                onTab={url.setTab}
            />
            <ReplacementsTable page={page} onAction={onAction} />
            {request !== null && (
                <ReplacementPanel
                    key={request.public_id}
                    request={request}
                    open={panelOpen}
                    onClose={() => url.closeRequest(request.public_id)}
                    onStep={(name) =>
                        flow.setStep({ name, request: request.public_id })
                    }
                />
            )}
            <ReplacementDialogs
                request={request}
                flow={flow}
                onDone={url.closeAndRefresh}
            />
            <OfflineRetryDialog
                title={t('offline.title')}
                heading={t('offline.heading')}
                description={t('offline.description')}
                retry={t('offline.retry')}
            />
        </PanelPage>
    );
}
