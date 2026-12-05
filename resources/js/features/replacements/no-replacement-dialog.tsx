import { PackageIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import { DialogError } from './dialog-error';
import { ReplacementNotice } from './replacement-notice';
import { SendFailedDialog } from './send-failed-dialog';
import type { ReplacementDetails } from './types';
import { useDecision } from './use-decision';

/**
 * «لا يتوفر بديل» (MW-5.4): the branch has no new piece. Another branch that has one is offered first («تحويل البديل
 * من فرع الظهرة», which reserves it there); otherwise, or instead, the store orders it from the supplier and the
 * customer is told when (about 5 days). There is no return.
 */
export function NoReplacementDialog({
    request,
    onTransfer,
    onClose,
}: {
    request: ReplacementDetails;
    onTransfer: (branch: string) => void;
    onClose: () => void;
}) {
    const { t } = useTranslation('replacements');
    const decision = useDecision(
        merchant.exchanges.supplierOrder.store.url(request.public_id),
    );
    const other = request.stock.find(
        (stock) => !stock.own && stock.available > 0,
    );
    const pieces =
        other === undefined
            ? ''
            : t('no_replacement.pieces', { count: other.available });

    return (
        <ReplacementNotice
            title={t('no_replacement.title')}
            icon={PackageIcon}
            tone="warning"
            heading={t('no_replacement.heading', {
                branch: request.branch.name,
            })}
            description={
                other === undefined
                    ? t('no_replacement.description_none')
                    : t('no_replacement.description', {
                          other: other.name,
                          pieces,
                      })
            }
            entries={[
                {
                    id: 'order',
                    label: t('common.order'),
                    value: <bdi>{request.reference}</bdi>,
                },
                ...(other === undefined
                    ? []
                    : [
                          {
                              id: 'available',
                              label: t('no_replacement.available_at'),
                              value: `${other.name} · ${pieces}`,
                          },
                      ]),
                {
                    id: 'supplier',
                    label: t('panel.rows.supplier'),
                    value: t('panel.rows.supplier_value', {
                        days: request.supplier_days,
                    }),
                    emphasis: true,
                },
            ]}
            onClose={onClose}
            actions={
                <>
                    <DialogError message={decision.error('request')} />
                    {other !== undefined && (
                        <Button
                            size="xl"
                            onClick={() => onTransfer(other.public_id)}
                        >
                            {t('no_replacement.transfer', {
                                branch: other.name,
                            })}
                        </Button>
                    )}
                    <Button
                        size="xl"
                        variant={other === undefined ? 'default' : 'ghost'}
                        loading={decision.processing}
                        onClick={() => decision.send()}
                    >
                        {t('no_replacement.supplier')}
                    </Button>
                    <SendFailedDialog decision={decision} onBack={onClose} />
                </>
            }
        />
    );
}
