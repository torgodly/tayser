import { PercentIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { EmptyState } from '@/components/empty-state';
import { ResultDialog } from '@/components/result-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';

/**
 * The bundles window when there is nothing to list (MW-2.4 «فاضية» 4119:26914: what a bundle is and the limit of 3
 * active, with «باقة جديدة») or the limit is reached (4119:27269: stop one first).
 */
export function BundleStateDialog({
    state,
    active,
    max,
    onNew,
    onClose,
}: {
    state: 'empty' | 'limit';
    active: number;
    max: number;
    onNew: () => void;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('products');

    return (
        <ResultDialog
            title={t('bundles.title')}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            <div className="flex flex-col items-center gap-6 pt-14 pb-8">
                <Badge tone="info">
                    {t('bundles.of_max', {
                        active: formatNumber(active, i18n.language),
                        max: formatNumber(max, i18n.language),
                    })}
                </Badge>
                <EmptyState
                    kind="empty"
                    icon={PercentIcon}
                    title={t(`bundles.${state}_title`)}
                    description={t(`bundles.${state}_description`, {
                        max: formatNumber(max, i18n.language),
                    })}
                    action={
                        state === 'empty' ? (
                            <Button onClick={onNew}>{t('bundles.new')}</Button>
                        ) : undefined
                    }
                />
            </div>
        </ResultDialog>
    );
}
