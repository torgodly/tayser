import { AlertCircleIcon } from '@hugeicons/core-free-icons';
import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultDialog, resultDialogActions } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import { formatMoney, formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { currentOrders } from './driver-summary';
import type { DriverDetails } from './types';

/**
 * «إيقاف فرج ك.؟» (MW-4.4 4160:68954): no longer offered for assignment; orders assigned to them go back «بانتظار سائق»
 * and the cash stays in their custody until handed over. With orders on them, the warning names them first. «إيقاف
 * السائق» (Danger text) and «تراجع».
 */
export function SuspendDialog({
    driver,
    onClose,
}: {
    driver: DriverDetails;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('drivers');
    const current = currentOrders(driver);
    const first = current[0];

    return (
        <ResultDialog
            title={t('suspend.title', { name: driver.short_name })}
            open
            focusStep="title"
            alert
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t('suspend.description')}
            </p>
            {first !== undefined && (
                <ResultPanel
                    icon={AlertCircleIcon}
                    tone="warning"
                    className="pt-8"
                    title={t('suspend.load', {
                        count: current.length,
                        formatted: formatNumber(current.length, i18n.language),
                    })}
                    description={t('suspend.load_description', {
                        order: [first.order.item, first.order.reference]
                            .filter((part) => part !== null)
                            .join(' · '),
                    })}
                />
            )}
            {driver.cash_in_custody_amount > 0 && (
                <SummaryList
                    entries={[
                        {
                            id: 'cash',
                            label: t('suspend.cash'),
                            value: formatMoney(
                                driver.cash_in_custody_amount,
                                i18n.language,
                            ),
                        },
                    ]}
                />
            )}
            <Form
                {...merchant.delivery.drivers.suspension.store.form(
                    driver.public_id,
                )}
                options={{ preserveScroll: true }}
                onSuccess={onClose}
                className={resultDialogActions()}
            >
                {({ processing }) => (
                    <>
                        <Button
                            type="submit"
                            size="xl"
                            variant="ghost"
                            className="text-destructive-subtle-foreground"
                            loading={processing}
                        >
                            {t('suspend.confirm')}
                        </Button>
                        <Button
                            type="button"
                            size="xl"
                            variant="ghost"
                            onClick={onClose}
                        >
                            {t('suspend.back')}
                        </Button>
                    </>
                )}
            </Form>
        </ResultDialog>
    );
}
