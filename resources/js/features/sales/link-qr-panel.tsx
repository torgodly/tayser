import { PrinterIcon } from '@hugeicons/core-free-icons';
import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { Skeleton } from '@/components/ui/skeleton';
import { useSecondsUntil } from '@/hooks/use-seconds-until';
import { formatMoney, formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { SaleDetails } from './types';

/** How long a link code (and a request sent by phone) is valid: SaleSession::LINK_CODE_MINUTES. */
export const LINK_CODE_MINUTES = 10;

function issueLinkCode(session: string, onBusy: (busy: boolean) => void) {
    router.post(
        merchant.sales.linkCode.store.url(session),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => onBusy(true),
            onFinish: () => onBusy(false),
        },
    );
}

/**
 * «ربط الزبون · رمز QR» (MW-1.2 4113:18474): a 10-minute code the customer scans in the app to claim the cart; a new
 * one is issued when the panel opens without a live code or when it expires. The page polls until the customer claims.
 */
export function LinkQrPanel({ sale }: { sale: SaleDetails }) {
    const { t, i18n } = useTranslation('sales');
    const code = sale.link_code;
    const secondsLeft = useSecondsUntil(code?.expires_at ?? null);
    const [issuing, setIssuing] = useState(false);
    const missing = code === null;
    const issue = () => issueLinkCode(sale.public_id, setIssuing);

    useEffect(() => {
        if (missing) {
            issueLinkCode(sale.public_id, setIssuing);
        }
    }, [missing, sale.public_id]);

    return (
        <div className="flex flex-col items-center gap-3 text-center">
            <div className="flex size-44 items-center justify-center rounded-3xl border border-shell-card-border bg-surface p-4">
                {code === null || issuing ? (
                    <Skeleton
                        aria-label={t('link.qr_loading')}
                        className="size-36 rounded-xl"
                    />
                ) : (
                    <img
                        src={code.qr}
                        alt={t('link.qr_alt', { code: code.code })}
                        className="size-36"
                    />
                )}
            </div>
            <p className="text-base font-bold text-foreground">
                {t('link.qr_title')}
            </p>
            <p className="text-xs text-foreground-secondary">
                {secondsLeft > 0 || code === null
                    ? t('link.qr_caption', {
                          reference: sale.reference,
                          amount: formatMoney(sale.amount, i18n.language),
                          minutes: formatNumber(
                              LINK_CODE_MINUTES,
                              i18n.language,
                          ),
                      })
                    : t('link.qr_expired')}
            </p>
            {code !== null && secondsLeft === 0 ? (
                <Button
                    size="xl"
                    className="w-full"
                    onClick={issue}
                    loading={issuing}
                >
                    {t('link.new_code')}
                </Button>
            ) : (
                <Button
                    size="xl"
                    variant="tinted"
                    className="w-full"
                    onClick={() => window.print()}
                    disabled={code === null}
                >
                    <Icon icon={PrinterIcon} />
                    {t('link.print')}
                </Button>
            )}
        </div>
    );
}
