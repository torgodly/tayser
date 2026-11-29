import { useTranslation } from 'react-i18next';

import {
    SegmentedControl,
    SegmentedControlItem,
} from '@/components/ui/segmented-control';

export type KitTheme = 'light' | 'dark';
export type KitDirection = 'rtl' | 'ltr';

type KitToolbarProps = {
    theme: KitTheme;
    direction: KitDirection;
    onThemeChange: (theme: KitTheme) => void;
    onDirectionChange: (direction: KitDirection) => void;
};

const directions = ['rtl', 'ltr'] as const;

/** The kit preview's sticky toolbar: light/dark and RTL/LTR switches. */
export function KitToolbar({
    theme,
    direction,
    onThemeChange,
    onDirectionChange,
}: KitToolbarProps) {
    const { t } = useTranslation('kit');

    return (
        <div className="sticky top-0 z-40 flex flex-wrap items-center gap-6 border-b border-border bg-background/95 px-8 py-3 backdrop-blur">
            <div className="flex items-center gap-3">
                <span className="text-xs font-medium text-foreground-secondary">
                    {t('toolbar.theme')}
                </span>
                <SegmentedControl
                    className="w-48"
                    aria-label={t('toolbar.theme')}
                    value={[theme]}
                    onValueChange={(value) =>
                        onThemeChange(value[0] === 'dark' ? 'dark' : 'light')
                    }
                >
                    <SegmentedControlItem value="light" data-kit-theme="light">
                        {t('toolbar.light')}
                    </SegmentedControlItem>
                    <SegmentedControlItem value="dark" data-kit-theme="dark">
                        {t('toolbar.dark')}
                    </SegmentedControlItem>
                </SegmentedControl>
            </div>
            <div className="flex items-center gap-3">
                <span className="text-xs font-medium text-foreground-secondary">
                    {t('toolbar.direction')}
                </span>
                <SegmentedControl
                    className="w-48"
                    aria-label={t('toolbar.direction')}
                    value={[direction]}
                    onValueChange={(value) =>
                        onDirectionChange(value[0] === 'ltr' ? 'ltr' : 'rtl')
                    }
                >
                    {directions.map((item) => (
                        <SegmentedControlItem
                            key={item}
                            value={item}
                            data-kit-dir={item}
                        >
                            <span dir="ltr">{item.toUpperCase()}</span>
                        </SegmentedControlItem>
                    ))}
                </SegmentedControl>
            </div>
        </div>
    );
}
