import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { DialogError } from './dialog-error';
import { planValue, productNoun } from './replacement-summary';
import { SendFailedDialog } from './send-failed-dialog';
import type { ReplacementDetails } from './types';
import { useDecision } from './use-decision';

/**
 * «استبدال التلفزيون» (MW-5.3 «العيب مؤكد»): a new piece of the same product is reserved from the stock (this
 * branch's, or the one chosen in «لا يتوفر بديل») and the customer gets the pickup code; the installment does not
 * change and the defective piece stays with the store.
 */
export function ConfirmDialog({
    request,
    branch,
    onBack,
    onClose,
}: {
    request: ReplacementDetails;
    branch: string | undefined;
    onBack: () => void;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('replacements');
    const decision = useDecision(
        merchant.exchanges.replacement.store.url(request.public_id),
    );
    const source =
        request.stock.find((stock) => stock.public_id === branch) ??
        request.stock.find((stock) => stock.own);

    return (
        <ResultDialog
            title={t('confirm.title', { product: productNoun(t, request) })}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t('confirm.description')}
            </p>
            <SummaryList
                cells
                entries={[
                    {
                        id: 'replacement',
                        label: t('confirm.replacement'),
                        value: t('confirm.replacement_value', {
                            product: request.product.name,
                        }),
                    },
                    {
                        id: 'stock',
                        label: t('confirm.from_stock'),
                        value: t('confirm.stock_value', {
                            branch: source?.name ?? request.branch.name,
                            count: formatNumber(
                                source?.available ?? 0,
                                i18n.language,
                            ),
                        }),
                    },
                    {
                        id: 'installment',
                        label: t('confirm.installment'),
                        value: planValue(t, request, i18n.language),
                    },
                ]}
            />
            <div className="flex flex-col gap-2.5 pt-3">
                <DialogError
                    message={
                        decision.error('branch') ?? decision.error('request')
                    }
                />
                <Button
                    size="xl"
                    loading={decision.processing}
                    onClick={() =>
                        decision.send(branch === undefined ? {} : { branch })
                    }
                >
                    {t('confirm.submit')}
                </Button>
                <Button size="xl" variant="ghost" onClick={onBack}>
                    {t('common.back')}
                </Button>
            </div>
            <SendFailedDialog decision={decision} onBack={onClose} />
        </ResultDialog>
    );
}
