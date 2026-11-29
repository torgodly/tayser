import { useId } from 'react';
import { useTranslation } from 'react-i18next';

import { Switch } from '@/components/ui/switch';
import { formatNumber } from '@/lib/format';

/** «تظهر في «العروض»» (MW-2.4 4119:27082) with «الباقة 2 من 3 النشطة»: on makes the bundle active (at most 3). */
export function BundleActiveSwitch({
    checked,
    position,
    max,
    onChange,
}: {
    checked: boolean;
    position: number;
    max: number;
    onChange: (checked: boolean) => void;
}) {
    const { t, i18n } = useTranslation('products');
    const id = useId();

    return (
        <div className="flex items-center gap-3">
            <div className="flex flex-1 flex-col gap-0.5">
                <label
                    htmlFor={id}
                    className="text-sm font-medium text-foreground"
                >
                    {t('bundles.show_in_offers')}
                </label>
                <p id={`${id}-hint`} className="text-xs text-muted-foreground">
                    {t('bundles.position', {
                        position: formatNumber(
                            Math.min(position, max),
                            i18n.language,
                        ),
                        max: formatNumber(max, i18n.language),
                    })}
                </p>
            </div>
            <Switch
                id={id}
                aria-describedby={`${id}-hint`}
                checked={checked}
                onCheckedChange={onChange}
            />
        </div>
    );
}
