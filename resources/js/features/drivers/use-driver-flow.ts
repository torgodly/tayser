import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { toast } from '@/components/ui/sonner';
import { formatMoney } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { DriverStep } from './driver-columns';
import type { DriverResult, DriverRow } from './types';

export type DriverWindow =
    | { name: 'add' }
    | { name: 'edit'; driver: DriverRow }
    | { name: 'settle' | 'suspend'; driver: string };

/**
 * The registry's windows (add, edit, settle a difference, suspend) and the outcome of the last change (`delivery_result`,
 * flashed once), which toasts: «أُضيف فرج ك.», «حُفظت التعديلات», «أُوقف», «أُعيد تفعيله», «سُوّي الفرق». Reactivating needs
 * no window.
 */
export function useDriverFlow({
    adding,
    openDriverId,
    openDriver,
}: {
    adding: boolean;
    /** The driver whose panel is open, if any. */
    openDriverId: string | null;
    openDriver: (publicId: string, then?: () => void) => void;
}) {
    const { t, i18n } = useTranslation('drivers');
    const flashed = (usePage().flash as { delivery_result?: DriverResult })
        .delivery_result;
    const [open, setOpen] = useState<DriverWindow | null>(
        adding ? { name: 'add' } : null,
    );

    useEffect(() => {
        if (
            flashed === undefined ||
            (!flashed.kind.startsWith('driver_') && flashed.kind !== 'settled')
        ) {
            return;
        }

        toast.success(
            t(`results.${flashed.kind}`, {
                name: flashed.driver?.short_name ?? '',
                amount: formatMoney(
                    Math.abs(flashed.amount ?? 0),
                    i18n.language,
                ),
            }),
        );
    }, [flashed, t, i18n.language]);

    return {
        open,
        close: () => setOpen(null),
        add: () => setOpen({ name: 'add' }),
        step: (step: DriverStep, driver: DriverRow) => {
            switch (step) {
                case 'edit':
                    setOpen({ name: 'edit', driver });
                    break;
                case 'reactivate':
                    router.post(
                        merchant.delivery.drivers.reactivation.store.url(
                            driver.public_id,
                        ),
                        {},
                        { preserveScroll: true },
                    );
                    break;
                case 'settle':
                case 'suspend': {
                    // From the table, the window opens once the panel has loaded, so it (not the panel) takes focus.
                    const show = () =>
                        setOpen({ name: step, driver: driver.public_id });

                    if (openDriverId === driver.public_id) {
                        show();
                    } else {
                        openDriver(driver.public_id, show);
                    }
                    break;
                }
                default:
                    openDriver(driver.public_id);
            }
        },
    };
}
