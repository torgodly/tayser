import { useTranslation } from 'react-i18next';

import { ResultDialogActions } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

import type { HandoverRefusal } from './use-handover';

/**
 * «تعذّر التسليم» (MW-1.4 4113:20896): the code belongs to an order that cannot be handed over now (not ready yet, out
 * with a driver, or already handed over). On the staff member's first such entry the order is named with its status
 * badge and heading, its reference and product; afterwards only the reason shows.
 */
export function HandoverNotReady({
    refusal,
    onClose,
}: {
    refusal: HandoverRefusal;
    onClose: () => void;
}) {
    const { t } = useTranslation('handover');
    const { status, reference, product } = refusal.details;

    return (
        <div className="flex flex-col gap-4">
            {status !== undefined && (
                <div className="flex flex-col items-start gap-2">
                    <Badge tone="info" size="sm">
                        {status}
                    </Badge>
                    <h3
                        tabIndex={-1}
                        data-step-focus=""
                        className="text-2xl font-bold text-foreground outline-none"
                    >
                        {t('not_handoverable.status', { status })}
                    </h3>
                </div>
            )}
            {reference !== undefined && (
                <SummaryList
                    entries={[
                        {
                            id: 'order',
                            label: t('rows.order'),
                            value: <bdi>{reference}</bdi>,
                        },
                        {
                            id: 'product',
                            label: t('rows.product'),
                            value: <bdi>{product}</bdi>,
                        },
                    ]}
                />
            )}
            <Alert tone="warning" role={undefined}>
                <AlertDescription>{refusal.message}</AlertDescription>
            </Alert>
            <ResultDialogActions>
                <Button size="xl" onClick={onClose}>
                    {t('not_handoverable.ok')}
                </Button>
            </ResultDialogActions>
        </div>
    );
}
