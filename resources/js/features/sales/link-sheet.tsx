import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import {
    SegmentedControl,
    SegmentedControlItem,
} from '@/components/ui/segmented-control';

import { LinkPhonePanel } from './link-phone-panel';
import { LinkQrPanel } from './link-qr-panel';
import type { SaleDetails } from './types';

type LinkMethod = 'qr' | 'phone';

type LinkSheetProps = {
    sale: SaleDetails;
    initialMethod?: LinkMethod;
    onPhone: (phone: string) => void;
    onUnreachable: () => void;
    onClose: () => void;
};

/**
 * «ربط الزبون» (MW-1.2 4113:18474 / 4113:18709): a QR code on screen the customer scans in their app, or the
 * customer's phone number when scanning is not possible.
 */
export function LinkSheet({
    sale,
    initialMethod = 'qr',
    onPhone,
    onUnreachable,
    onClose,
}: LinkSheetProps) {
    const { t } = useTranslation('sales');
    const [method, setMethod] = useState<LinkMethod>(initialMethod);

    return (
        <DetailSheet
            variant="flow"
            title={t('link.title')}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            <SegmentedControl
                aria-label={t('link.method')}
                value={[method]}
                onValueChange={(value) =>
                    setMethod(value[0] === 'phone' ? 'phone' : 'qr')
                }
            >
                <SegmentedControlItem value="qr">
                    {t('link.qr')}
                </SegmentedControlItem>
                <SegmentedControlItem value="phone">
                    {t('link.phone')}
                </SegmentedControlItem>
            </SegmentedControl>
            {method === 'qr' ? (
                <LinkQrPanel sale={sale} />
            ) : (
                <LinkPhonePanel
                    sale={sale}
                    onSend={onPhone}
                    onUnreachable={onUnreachable}
                />
            )}
        </DetailSheet>
    );
}
