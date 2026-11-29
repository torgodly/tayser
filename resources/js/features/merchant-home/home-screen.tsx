import {
    DashboardSquare01Icon,
    File01Icon,
    PlusSignIcon,
} from '@hugeicons/core-free-icons';
import { Deferred, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { PanelPage } from '@/components/panel-page';
import { buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatDate } from '@/lib/format';
import { givenName } from '@/lib/person-name';
import merchant from '@/routes/merchant';

import { FirstDayDialog } from './first-day-dialog';
import { HomeBranchPicker } from './home-branch-picker';
import { HomeKpiRow } from './home-kpis';
import { HomeSalesChart } from './home-sales-chart';
import { HomeKpiSkeleton, HomeRowSkeleton } from './home-skeleton';
import { HomeStoreNotice } from './home-store-notice';
import { HomeTasks } from './home-tasks';
import { HomeTodayOrders } from './home-today-orders';
import { HomeTopProducts } from './home-top-products';
import type { MerchantHomeProps } from './types';

const MORNING_ENDS_AT = 12;

/**
 * MW-1.0 «الرئيسية» (4103:40202): the greeting, the store's state, then the deferred KPI cards, «يحتاج إجراء», the
 * 12-month sales chart, the most ordered products and today's orders, each with a skeleton until it arrives. Sellers
 * (4113:24957) see the order cards, tasks and orders without money; the owner picks a branch or all of them.
 */
export function HomeScreen(props: MerchantHomeProps) {
    const { t, i18n } = useTranslation('home');
    const { greeting, can, store } = props;
    const locale = i18n.language;
    const date = formatDate(greeting.today, locale, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });
    const branch =
        greeting.branch ??
        (props.branches.length > 0 ? t('all_branches') : null);
    const money = can.financials;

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
                    : branch === null
                      ? t('context_store', {
                            organization: greeting.organization,
                            date,
                        })
                      : t('context', {
                            organization: greeting.organization,
                            branch,
                            date,
                        })
            }
            actions={
                <>
                    {props.branches.length > 0 && (
                        <HomeBranchPicker
                            branches={props.branches}
                            selected={props.selected_branch}
                        />
                    )}
                    {money ? (
                        <Link
                            href={merchant.reports.url()}
                            className={buttonVariants({ variant: 'outline' })}
                        >
                            <Icon icon={File01Icon} />
                            {t('month_report')}
                        </Link>
                    ) : can.sell ? (
                        <Link
                            href={merchant.sales.new.url()}
                            className={buttonVariants({ variant: 'outline' })}
                        >
                            <Icon icon={PlusSignIcon} />
                            {t('new_sale')}
                        </Link>
                    ) : null}
                </>
            }
        >
            <HomeStoreNotice store={store} />
            <Deferred
                data="kpis"
                fallback={<HomeKpiSkeleton cards={money ? 4 : 2} />}
            >
                {props.kpis !== undefined && (
                    <HomeKpiRow kpis={props.kpis} sales={props.sales ?? null} />
                )}
            </Deferred>
            <div className="flex flex-col gap-4.5 lg:flex-row">
                <Deferred data="tasks" fallback={<HomeRowSkeleton single />}>
                    <div className="flex lg:w-90 lg:shrink-0">
                        <HomeTasks tasks={props.tasks ?? []} />
                    </div>
                </Deferred>
                {money && (
                    <Deferred
                        data="sales"
                        fallback={<HomeRowSkeleton single />}
                    >
                        {props.sales !== undefined && props.sales !== null && (
                            <HomeSalesChart sales={props.sales} />
                        )}
                    </Deferred>
                )}
            </div>
            {can.orders && (
                <div className="flex flex-col gap-4.5 lg:flex-row lg:items-start">
                    {money && (
                        <Deferred
                            data="sales"
                            fallback={<HomeRowSkeleton single />}
                        >
                            {props.sales !== undefined &&
                                props.sales !== null && (
                                    <HomeTopProducts
                                        sales={props.sales}
                                        month={`${props.sales.months.at(-1)?.month ?? greeting.today.slice(0, 7)}-01`}
                                    />
                                )}
                        </Deferred>
                    )}
                    <Deferred
                        data="today_orders"
                        fallback={<HomeRowSkeleton single />}
                    >
                        {props.today_orders !== undefined &&
                            props.today_orders !== null && (
                                <HomeTodayOrders
                                    orders={props.today_orders}
                                    showPrice={money}
                                />
                            )}
                    </Deferred>
                </div>
            )}
            {props.is_first_day && <FirstDayDialog />}
        </PanelPage>
    );
}
