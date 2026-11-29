import { InformationCircleIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import {
    Popover,
    PopoverContent,
    PopoverDescription,
    PopoverHeader,
    PopoverTitle,
    PopoverTrigger,
} from '@/components/ui/popover';
import {
    Tooltip,
    TooltipBody,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const sides = ['top', 'bottom', 'left', 'right'] as const;

/** Tooltip (327:41: sm and md × four sides) and Popover (327:42). */
export function FloatingPreview() {
    const { t } = useTranslation('kit');

    return (
        <>
            <PreviewSection
                id="tooltip"
                title={t('sections.tooltip')}
                figmaNode="327:41"
            >
                <PreviewRow label="sm">
                    {sides.map((side) => (
                        <Tooltip key={side}>
                            <TooltipTrigger
                                render={
                                    <Button
                                        variant="outline"
                                        data-kit-tooltip={`sm-${side}`}
                                    />
                                }
                            >
                                {t(`sides.${side}`)}
                            </TooltipTrigger>
                            <TooltipContent side={side}>
                                {t('sample.tooltip_action')}
                            </TooltipContent>
                        </Tooltip>
                    ))}
                </PreviewRow>
                <PreviewRow label="md">
                    {sides.map((side) => (
                        <Tooltip key={side}>
                            <TooltipTrigger
                                render={
                                    <Button
                                        variant="outline"
                                        data-kit-tooltip={`md-${side}`}
                                    />
                                }
                            >
                                {t(`sides.${side}`)}
                            </TooltipTrigger>
                            <TooltipContent side={side} size="md">
                                {t('sample.tooltip_title')}
                                <TooltipBody>
                                    {t('sample.tooltip_body')}
                                </TooltipBody>
                            </TooltipContent>
                        </Tooltip>
                    ))}
                </PreviewRow>
            </PreviewSection>
            <PreviewSection
                id="popover"
                title={t('sections.popover')}
                figmaNode="327:42"
            >
                <Popover>
                    <PopoverTrigger
                        render={<Button variant="ghost" className="w-fit" />}
                    >
                        <Icon icon={InformationCircleIcon} />
                        {t('sample.popover_open')}
                    </PopoverTrigger>
                    <PopoverContent>
                        <PopoverHeader>
                            <PopoverTitle>
                                {t('sample.popover_title')}
                            </PopoverTitle>
                        </PopoverHeader>
                        <PopoverDescription>
                            {t('sample.popover_body')}
                        </PopoverDescription>
                        <a
                            href="#kit-popover"
                            className="w-fit rounded-xs text-xs font-bold text-brand-subtle-foreground outline-none focus-visible:shadow-focus"
                        >
                            {t('sample.popover_link')}
                        </a>
                    </PopoverContent>
                </Popover>
            </PreviewSection>
        </>
    );
}
