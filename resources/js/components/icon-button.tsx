import { Button, type ButtonProps } from '@/components/ui/button';
import { Icon, type IconProps } from '@/components/ui/icon';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';

type IconButtonProps = Omit<ButtonProps, 'children' | 'size'> & {
    icon: IconProps['icon'];
    label: string;
    size?: 'sm' | 'md' | 'lg';
    /** Logical sides follow the reading direction; prefer them over `left`/`right`. */
    tooltipSide?:
        | 'top'
        | 'bottom'
        | 'inline-start'
        | 'inline-end'
        | 'left'
        | 'right';
};

const sizes = { sm: 'icon-sm', md: 'icon', lg: 'icon-lg' } as const;

/** The Figma Icon Button (Primary/Secondary/Outline/Ghost × 32/36/44): a square button whose label is its accessible name and its required sm Tooltip. */
export function IconButton({
    icon,
    label,
    size = 'md',
    variant = 'ghost',
    tooltipSide = 'top',
    ...props
}: IconButtonProps) {
    return (
        <Tooltip>
            <TooltipTrigger
                describes={false}
                render={
                    <Button
                        aria-label={label}
                        variant={variant}
                        size={sizes[size]}
                        {...props}
                    />
                }
            >
                <Icon icon={icon} />
            </TooltipTrigger>
            <TooltipContent side={tooltipSide}>{label}</TooltipContent>
        </Tooltip>
    );
}
