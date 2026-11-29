import { Download04Icon, PlusSignCircleIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';

/**
 * The MW-2.0 header actions (4103:41328), for owners and branch managers: «منتج جديد» (primary), «استيراد Excel»
 * and «الباقات» (outline), icons after the label.
 */
export function ProductsHeaderActions({
    onNew,
    onImport,
    onBundles,
}: {
    onNew: () => void;
    onImport: () => void;
    onBundles: () => void;
}) {
    const { t } = useTranslation('products');

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Button onClick={onNew}>
                {t('actions.new')}
                <Icon icon={PlusSignCircleIcon} />
            </Button>
            <Button variant="outline" onClick={onImport}>
                {t('actions.import')}
                <Icon icon={Download04Icon} />
            </Button>
            <Button variant="outline" onClick={onBundles}>
                {t('actions.bundles')}
            </Button>
        </div>
    );
}
