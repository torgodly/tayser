import { Deferred } from '@inertiajs/react';

import { HomeSalesChart } from './home-sales-chart';
import { HomeRowSkeleton } from './home-skeleton';
import { HomeTasks } from './home-tasks';
import { HomeTodayOrders } from './home-today-orders';
import { HomeTopProducts } from './home-top-products';
import type { MerchantHomeProps } from './types';

/** Two columns from 1024: the wide one at the inline start (right in RTL), the 360 px one at the inline end. */
const row =
    'grid grid-cols-1 items-start gap-4.5 lg:grid-cols-[minmax(0,1fr)_22.5rem]';

/**
 * The home's two rows in Figma's order (4103:40202): the sales chart, then «يحتاج إجراء» at the inline end; today's
 * orders, then «الأكثر طلباً» at the inline end. Logical grid columns, so LTR mirrors. Without money (the seller,
 * 4113:24957) «يحتاج إجراء» keeps its narrow column at the inline end and today's orders span the row below.
 * Stacked below 1024, every card takes the full width.
 */
export function HomeGrid(props: MerchantHomeProps) {
    const { can, greeting } = props;
    const money = can.financials;
    const sales = props.sales ?? null;

    return (
        <>
            <div className={row}>
                {money && (
                    <Deferred
                        data="sales"
                        fallback={<HomeRowSkeleton single />}
                    >
                        {sales !== null && <HomeSalesChart sales={sales} />}
                    </Deferred>
                )}
                <div className="flex lg:col-start-2">
                    <Deferred
                        data="tasks"
                        fallback={<HomeRowSkeleton single />}
                    >
                        <HomeTasks tasks={props.tasks ?? []} />
                    </Deferred>
                </div>
            </div>
            {can.orders && (
                <div className={money ? row : 'grid grid-cols-1'}>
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
                    {money && (
                        <Deferred
                            data="sales"
                            fallback={<HomeRowSkeleton single />}
                        >
                            {sales !== null && (
                                <HomeTopProducts
                                    sales={sales}
                                    month={`${sales.months.at(-1)?.month ?? greeting.today.slice(0, 7)}-01`}
                                />
                            )}
                        </Deferred>
                    )}
                </div>
            )}
        </>
    );
}
