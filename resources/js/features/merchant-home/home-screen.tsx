import { DashboardSquare01Icon } from '@hugeicons/core-free-icons';
import { Deferred } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { PanelPage } from '@/components/panel-page';
import { usePageHelp } from '@/layouts/shell/page-help';
import { formatWeekdayDate } from '@/lib/format';
import { givenName } from '@/lib/person-name';

import { FirstDayDialog } from './first-day-dialog';
import { HomeActivationSteps } from './home-activation-steps';
import { HomeExplainer } from './home-explainer';
import { HomeGrid } from './home-grid';
import { HomeHeaderAction } from './home-header-action';
import { HomeKpiRow } from './home-kpis';
import { HomeKpiSkeleton } from './home-skeleton';
import { HomeStoreNotice } from './home-store-notice';
import { HomeTour } from './home-tour';
import type { MerchantHomeProps } from './types';
import { useHomeTour } from './use-home-tour';

const MORNING_ENDS_AT = 12;

/**
 * MW-1.0 «الرئيسية» (4103:40202): the greeting with «تقرير الشهر» (the seller: «بيع جديد», 4113:24957), the store's
 * state and activation steps, the deferred KPI cards, then two rows in Figma's order: the 12-month chart with
 * «يحتاج إجراء» (360 wide) at the inline end, and today's orders with «الأكثر طلباً» at the inline end. The tour
 * runs once; the rail's «؟» opens «شرح الصفحة».
 */
export function HomeScreen(props: MerchantHomeProps) {
    const { t, i18n } = useTranslation('home');
    const { greeting, can, store } = props;
    const locale = i18n.language;
    const [explainerOpen, setExplainerOpen] = useState(false);
    const tour = useHomeTour(
        !props.is_first_day && store.status === 'active',
        props.tour_seen,
    );
    const branch =
        greeting.branch ??
        (props.branches.length > 0 ? t('all_branches') : null);
    const context = {
        organization: greeting.organization,
        branch,
        date: formatWeekdayDate(greeting.today, locale),
    };
    usePageHelp(() => setExplainerOpen(true));

    return (
        <PanelPage
            title={t(
                new Date().getHours() < MORNING_ENDS_AT
                    ? 'greeting_morning'
                    : 'greeting_evening',
                { name: givenName(greeting.name) },
            )}
            pageName={t('shell:items.merchant.dashboard')}
            icon={DashboardSquare01Icon}
            description={
                store.status === 'pending_activation'
                    ? t('store.pending_context')
                    : t(branch === null ? 'context_store' : 'context', context)
            }
            actions={<HomeHeaderAction can={can} />}
        >
            <HomeStoreNotice store={store} />
            <Deferred
                data="kpis"
                fallback={<HomeKpiSkeleton cards={can.financials ? 4 : 2} />}
            >
                {props.kpis !== undefined && (
                    <HomeKpiRow
                        kpis={props.kpis}
                        sales={props.sales ?? null}
                        today={greeting.today}
                    />
                )}
            </Deferred>
            {props.activation !== null && (
                <HomeActivationSteps steps={props.activation} />
            )}
            <HomeGrid {...props} />
            {props.is_first_day && <FirstDayDialog />}
            <HomeTour
                step={props.tasks === undefined ? null : tour.step}
                onStep={tour.go}
                onFinish={tour.finish}
            />
            <HomeExplainer
                open={explainerOpen}
                onOpenChange={setExplainerOpen}
                onReplayTour={() => {
                    setExplainerOpen(false);
                    tour.go(0);
                }}
            />
        </PanelPage>
    );
}
