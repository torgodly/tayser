import { useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import {
    SegmentedControl,
    SegmentedControlItem,
} from '@/components/ui/segmented-control';
import { PreviewSection } from '@/features/kit-preview/components/preview-section';
import { ShellSampleContent } from '@/features/kit-preview/components/shell-sample-content';
import { sampleShells } from '@/features/kit-preview/lib/sample-shell';
import type { PortalKey, Shell, ShellCounts, User } from '@/types';

const portals = ['merchant', 'bank', 'admin'] as const;
const widths = [1440, 1280, 1024, 768, 390] as const;

export type RenderShell = (props: {
    portal: PortalKey;
    shell: Shell;
    counts: ShellCounts;
    user: User;
    children: ReactNode;
}) => ReactNode;

/**
 * Web · App Shell (566:1935) per portal at the Figma sizes (1440, 1280, 1024, 768) and a phone width, 1024 high, with
 * sample content. The shell is a container query, so each frame shows that breakpoint at any window size.
 */
export function ShellsPreview({ renderShell }: { renderShell: RenderShell }) {
    const { t } = useTranslation('kit');
    const [portal, setPortal] = useState<PortalKey>('merchant');
    const [width, setWidth] = useState<number>(1440);
    const sample = sampleShells[portal];

    return (
        <PreviewSection
            id="shells"
            title={t('sections.shells')}
            figmaNode="566:1935"
        >
            <div className="flex flex-wrap items-center gap-4">
                <SegmentedControl
                    className="w-80"
                    aria-label={t('toolbar.portal')}
                    value={[portal]}
                    onValueChange={(value) =>
                        setPortal(
                            (value[0] as PortalKey | undefined) ?? 'merchant',
                        )
                    }
                >
                    {portals.map((item) => (
                        <SegmentedControlItem
                            key={item}
                            value={item}
                            data-kit-portal={item}
                        >
                            {t(`portals.${item}`)}
                        </SegmentedControlItem>
                    ))}
                </SegmentedControl>
                <SegmentedControl
                    className="w-100"
                    aria-label={t('toolbar.width')}
                    value={[String(width)]}
                    onValueChange={(value) =>
                        setWidth(Number(value[0] ?? 1440))
                    }
                >
                    {widths.map((item) => (
                        <SegmentedControlItem
                            key={item}
                            value={String(item)}
                            data-kit-width={item}
                        >
                            <span dir="ltr">{item}</span>
                        </SegmentedControlItem>
                    ))}
                </SegmentedControl>
            </div>
            <div className="max-w-full overflow-x-auto">
                <div
                    data-kit-shell={`${portal}-${width}`}
                    className="h-256 overflow-y-auto rounded-xl ring-1 ring-border"
                    style={{ width }}
                >
                    {renderShell({
                        portal,
                        shell: sample.shell,
                        counts: sample.counts,
                        user: sample.user,
                        children: <ShellSampleContent portal={portal} />,
                    })}
                </div>
            </div>
        </PreviewSection>
    );
}
