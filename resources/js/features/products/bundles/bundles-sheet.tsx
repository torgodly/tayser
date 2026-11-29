import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { formatNumber } from '@/lib/format';

import type { BundleRow, BundlesPanel } from '../types';
import { BundleCard } from './bundle-card';

/**
 * The bundles side panel (MW-2.4 4133:42701): «2 من 3 نشطة» (or «باقة توقفت لنفاد منتج» when one auto-stopped,
 * 4133:43691), a card per bundle that opens its form, and «باقة جديدة». Skeleton cards while it loads.
 */
export function BundlesSheet({
    bundles,
    onClose,
    onOpen,
    onNew,
}: {
    bundles: BundlesPanel | undefined;
    onClose: () => void;
    onOpen: (bundle: BundleRow) => void;
    onNew: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const autoStopped =
        bundles?.list.some((bundle) => bundle.status === 'auto_stopped') ??
        false;

    return (
        <DetailSheet
            title={t('bundles.title')}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            {bundles === undefined ? (
                [0, 1, 2].map((index) => (
                    <Skeleton key={index} className="h-30 rounded-xl" />
                ))
            ) : (
                <>
                    <Badge
                        tone={autoStopped ? 'warning' : 'info'}
                        className="self-center"
                    >
                        {autoStopped
                            ? t('bundles.auto_stopped_notice')
                            : t('bundles.active_of', {
                                  active: formatNumber(
                                      bundles.active,
                                      i18n.language,
                                  ),
                                  max: formatNumber(bundles.max, i18n.language),
                              })}
                    </Badge>
                    <ul className="flex flex-col gap-3">
                        {bundles.list.map((bundle) => (
                            <li key={bundle.public_id}>
                                <BundleCard
                                    bundle={bundle}
                                    onOpen={() => onOpen(bundle)}
                                />
                            </li>
                        ))}
                    </ul>
                    <Button size="xl" className="mt-3 w-full" onClick={onNew}>
                        {t('bundles.new')}
                    </Button>
                </>
            )}
        </DetailSheet>
    );
}
