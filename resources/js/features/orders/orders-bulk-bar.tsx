import { CheckmarkCircle02Icon, PrinterIcon } from '@hugeicons/core-free-icons';
import { useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { useNow } from '@/hooks/use-now';
import { formatNumber } from '@/lib/format';

import { BulkAcceptDialog } from './bulk-accept-dialog';
import { deadlinePassed } from './order-deadline';
import { OrderReceipts } from './order-receipts';
import type { OrderRow } from './types';

/**
 * The bulk bar over the orders table (4148:53688, Brand/Subtle, px20 py8, gap8), in reading order: «2 محددة» and
 * «إلغاء التحديد» at the inline start, then «طباعة إيصالات التسليم» and «قبول المحدد» (the new orders among them, for
 * those who may answer, after its confirmation window) at the inline end. Orders past their response deadline are left
 * out of the acceptance (the server refuses them).
 */
export function OrdersBulkBar({
    selected,
    canRespond,
    onClear,
}: {
    selected: OrderRow[];
    canRespond: boolean;
    onClear: () => void;
}) {
    const { t, i18n } = useTranslation('orders');
    const [confirming, setConfirming] = useState(false);
    const acceptRef = useRef<HTMLButtonElement>(null);
    const now = useNow();
    // The server refuses an order whose response window is over, so it is neither listed nor counted.
    const waiting = selected.filter(
        (order) => order.status === 'new' && !deadlinePassed(order, now),
    );
    const print = () => {
        document.documentElement.dataset.printing = 'receipts';
        window.print();
        delete document.documentElement.dataset.printing;
    };

    return (
        <div
            role="region"
            aria-label={t('bulk.label')}
            className="flex flex-wrap items-center gap-2 border-b border-border-subtle bg-brand-subtle px-5 py-2"
        >
            <p
                className="text-sm font-bold text-brand-subtle-foreground"
                aria-live="polite"
            >
                {t('bulk.selected', {
                    formatted: formatNumber(selected.length, i18n.language),
                })}
            </p>
            <Button variant="ghost" size="sm" onClick={onClear}>
                {t('bulk.clear')}
            </Button>
            <span className="flex-1" />
            <Button variant="outline" size="sm" onClick={print}>
                {t('bulk.print')}
                <Icon icon={PrinterIcon} />
            </Button>
            {canRespond && waiting.length > 0 && (
                <Button
                    ref={acceptRef}
                    size="sm"
                    onClick={() => setConfirming(true)}
                >
                    {t('bulk.accept')}
                    <Icon icon={CheckmarkCircle02Icon} />
                </Button>
            )}
            {confirming && (
                <BulkAcceptDialog
                    orders={waiting}
                    onAccepted={() => {
                        setConfirming(false);
                        onClear();
                    }}
                    onClose={() => {
                        setConfirming(false);
                        acceptRef.current?.focus();
                    }}
                />
            )}
            {createPortal(<OrderReceipts orders={selected} />, document.body)}
        </div>
    );
}
