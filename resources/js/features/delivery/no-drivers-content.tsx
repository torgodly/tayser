import { UserAdd01Icon } from '@hugeicons/core-free-icons';
import { Form, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultDialogActions } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { Button, buttonVariants } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import merchant from '@/routes/merchant';

import type { DeliveryDetails } from './types';

/**
 * «تعيين سائق · لا سائقين» (MW-4.1 4160:66965): no active driver at the order's branch. «إضافة سائق» opens the
 * registry's «إضافة سائق» (owner and branch manager), and «تحويل إلى استلام من الفرع» lets the customer collect it with
 * the pickup code instead.
 */
export function NoDriversContent({
    order,
    canAddDriver,
}: {
    order: DeliveryDetails;
    canAddDriver: boolean;
}) {
    const { t } = useTranslation('delivery');

    return (
        <Form
            {...merchant.delivery.return.store.form(order.public_id)}
            options={{ preserveScroll: true }}
            className="flex flex-col gap-4 pt-16"
        >
            {({ processing }) => (
                <>
                    <ResultPanel
                        icon={UserAdd01Icon}
                        tone="info"
                        title={t('assign.none.title')}
                        description={t('assign.none.description')}
                    />
                    <ResultDialogActions>
                        {canAddDriver && (
                            <Link
                                href={merchant.delivery.drivers.url({
                                    query: { add: '1' },
                                })}
                                className={cn(buttonVariants({ size: 'xl' }))}
                            >
                                {t('assign.none.add')}
                            </Link>
                        )}
                        <Button
                            type="submit"
                            size="xl"
                            variant={canAddDriver ? 'ghost' : 'default'}
                            loading={processing}
                        >
                            {t('assign.none.pickup')}
                        </Button>
                    </ResultDialogActions>
                </>
            )}
        </Form>
    );
}
