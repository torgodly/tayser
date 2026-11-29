import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import merchant from '@/routes/merchant';

import { DecisionButtons } from './decision-buttons';
import { OrderSelect } from './order-select';
import type { NamedRef, OrderRow } from './types';

/**
 * «تحويل لفرع آخر» from a new order's ⋯ menu (MW-3.4, «يمكن تحويل الطلبات الجديدة»): the order and its reservation
 * move to the chosen active branch of the store, its manager is told, and the deadline stays as it is. A branch that
 * lacks a product refuses with the reason.
 */
export function TransferDialog({
    order,
    branches,
    onClose,
}: {
    order: OrderRow;
    branches: NamedRef[];
    onClose: () => void;
}) {
    const { t } = useTranslation('orders');
    const targets = branches.filter(
        (branch) => branch.public_id !== order.branch.public_id,
    );
    const [branch, setBranch] = useState(targets[0]?.public_id ?? '');

    return (
        <ResultDialog
            title={t('transfer.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t('transfer.description')}
            </p>
            <SummaryList
                divided
                className="bg-transparent px-0"
                entries={[
                    {
                        id: 'order',
                        label: t('results.order'),
                        value: <bdi>{order.reference}</bdi>,
                    },
                    {
                        id: 'branch',
                        label: t('transfer.branch'),
                        value: (
                            <OrderSelect
                                label={t('transfer.branch')}
                                value={branch}
                                options={targets.map((target) => ({
                                    value: target.public_id,
                                    label: target.name,
                                }))}
                                onChange={setBranch}
                            />
                        ),
                    },
                ]}
            />
            <Form
                {...merchant.orders.transfer.store.form(order.public_id)}
                transform={() => ({ branch })}
                options={{ preserveScroll: true }}
                className="flex flex-col gap-2.5 pt-3 pb-8.5"
            >
                {({ processing, errors }) => (
                    <>
                        <DecisionButtons
                            confirm={t('transfer.confirm')}
                            processing={processing}
                            error={errors.order ?? errors.branch}
                            disabled={branch === ''}
                            onBack={onClose}
                        />
                    </>
                )}
            </Form>
        </ResultDialog>
    );
}
