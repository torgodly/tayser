import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';

import {
    Alert,
    AlertAction,
    AlertActions,
    AlertDescription,
    AlertTitle,
} from '@/components/ui/alert';
import { formatAmount, formatNumber } from '@/lib/format';

import type { PriceCheck, PriceNotice } from './price-notice';

/**
 * The list's price notices (MW-2.0): «تم تعديل سعر …» after a price change (4103:43242: live at once, orders already
 * sent keep their price), and «تحقق من سعر …» when a change above 30% waits for the merchant (4103:43087): «تأكيد
 * السعر» saves it confirmed, «تعديل السعر» reopens the product's panel on its price, «لاحقاً» leaves the price as it
 * was. Once the panel that raised it has closed, the check (and the update confirmed from it) takes focus on its title,
 * so keyboard and screen-reader users land on the outcome instead of the page body.
 */
export function PriceNoticeAlert({
    notice,
    panelOpen,
    onEdit,
    onChange,
}: {
    notice: PriceNotice;
    panelOpen: boolean;
    onEdit: (check: PriceCheck) => void;
    onChange: (notice: PriceNotice | null) => void;
}) {
    const { t, i18n } = useTranslation('products');
    const [processing, setProcessing] = useState(false);
    const titleRef = useRef<HTMLParagraphElement>(null);
    const takesFocus =
        notice.kind === 'check' ||
        (notice.kind === 'updated' && notice.focus === true);

    useEffect(() => {
        if (!takesFocus || panelOpen) {
            return;
        }

        // After the closing panel has handed focus back to its trigger.
        const timer = window.setTimeout(() => titleRef.current?.focus(), 0);

        return () => window.clearTimeout(timer);
    }, [notice, takesFocus, panelOpen]);

    if (notice.kind !== 'check') {
        return (
            <Alert tone="info">
                <AlertTitle
                    ref={titleRef}
                    tabIndex={-1}
                    className="outline-none"
                >
                    {notice.kind === 'updated'
                        ? t('notices.price_updated_title', {
                              name: notice.name,
                          })
                        : t('notices.prices_updated_title', {
                              count: notice.count,
                              formatted: formatNumber(
                                  notice.count,
                                  i18n.language,
                              ),
                          })}
                </AlertTitle>
                <AlertDescription>
                    {t('notices.price_updated_description')}
                </AlertDescription>
            </Alert>
        );
    }

    const { check } = notice;
    const amount = (dirham: number) => formatAmount(dirham, i18n.language);
    const percent = Math.round(
        (Math.abs(check.price - check.previous) / Math.max(check.previous, 1)) *
            100,
    );

    return (
        <Alert tone="danger" urgent>
            <AlertTitle ref={titleRef} tabIndex={-1} className="outline-none">
                {t('price_warning.title', { name: check.name })}
            </AlertTitle>
            <AlertDescription>
                {t(
                    check.price > check.previous
                        ? 'price_warning.higher'
                        : 'price_warning.lower',
                    {
                        price: amount(check.price),
                        previous: amount(check.previous),
                        percent: formatNumber(percent, i18n.language),
                    },
                )}
            </AlertDescription>
            <AlertActions>
                <AlertAction
                    disabled={processing}
                    onClick={() =>
                        router.put(
                            check.url,
                            { ...check.data, confirm_large_price_change: true },
                            {
                                preserveScroll: true,
                                preserveState: true,
                                onStart: () => setProcessing(true),
                                onFinish: () => setProcessing(false),
                                onSuccess: () =>
                                    onChange({
                                        kind: 'updated',
                                        name: check.name,
                                        focus: true,
                                    }),
                            },
                        )
                    }
                >
                    {t('price_warning.confirm')}
                </AlertAction>
                <AlertAction
                    onClick={() => {
                        onChange(null);
                        onEdit(check);
                    }}
                >
                    {t('price_warning.edit')}
                </AlertAction>
                <AlertAction variant="secondary" onClick={() => onChange(null)}>
                    {t('price_warning.later')}
                </AlertAction>
            </AlertActions>
        </Alert>
    );
}
