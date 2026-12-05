import { DashboardSquare01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { PanelPage } from '@/components/panel-page';
import type { UrlQuery } from '@/hooks/use-url-query';

import { DriverFormSheet } from './driver-form-sheet';
import { DriverPanel } from './driver-panel';
import { DriversHeaderActions } from './drivers-header-actions';
import { DriversKpis } from './drivers-kpis';
import { DriversTable } from './drivers-table';
import { SettleDialog } from './settle-dialog';
import { SuspendDialog } from './suspend-dialog';
import type { DriversPageProps } from './types';
import { useDriverFlow } from './use-driver-flow';
import { useDriversUrl } from './use-drivers-url';

/**
 * «السائقون» (MW-4.4 4158:67962): the registry for organisation only (no driver app): «إضافة سائق» and «تصدير», the KPI
 * cards, the table, the driver's panel and its windows (edit, settle a cash difference, suspend).
 */
export function DriversScreen({ page }: { page: DriversPageProps }) {
    const { t } = useTranslation('drivers');
    const url = useDriversUrl();
    const flow = useDriverFlow({
        adding: url.adding,
        openDriverId: page.driver?.public_id ?? null,
        openDriver: url.openDriver,
    });
    const driver = page.driver;
    const query: UrlQuery = {
        status: page.filters.status ?? undefined,
        search: page.filters.search ?? undefined,
        branch: page.filters.branch ?? undefined,
        page:
            page.drivers.meta.current_page > 1
                ? String(page.drivers.meta.current_page)
                : undefined,
    };
    const open = flow.open;
    const unsettled = driver?.cash.find(
        (cash) => cash.status === 'discrepancy' && cash.settlement === null,
    );

    return (
        <PanelPage
            title={t('title')}
            icon={DashboardSquare01Icon}
            description={t('description')}
            actions={<DriversHeaderActions query={query} onAdd={flow.add} />}
        >
            <DriversKpis
                counts={page.counts}
                status={page.filters.status}
                onStatus={url.setStatus}
            />
            <DriversTable page={page} query={query} onStep={flow.step} />
            {driver !== null && (
                <DriverPanel
                    key={driver.public_id}
                    driver={driver}
                    open={
                        open === null ||
                        open.name === 'settle' ||
                        open.name === 'suspend'
                    }
                    onClose={() => url.closeDriver(driver.public_id)}
                    onStep={(step) => flow.step(step, driver)}
                />
            )}
            {(open?.name === 'add' || open?.name === 'edit') && (
                <DriverFormSheet
                    driver={open.name === 'edit' ? open.driver : null}
                    branches={page.branches}
                    defaultBranch={page.branch?.public_id ?? null}
                    onClose={() => {
                        flow.close();
                        if (url.adding) {
                            url.closeAdd();
                        }
                    }}
                />
            )}
            {open?.name === 'settle' &&
                driver?.public_id === open.driver &&
                unsettled !== undefined && (
                    <SettleDialog cash={unsettled} onClose={flow.close} />
                )}
            {open?.name === 'suspend' && driver?.public_id === open.driver && (
                <SuspendDialog driver={driver} onClose={flow.close} />
            )}
        </PanelPage>
    );
}
