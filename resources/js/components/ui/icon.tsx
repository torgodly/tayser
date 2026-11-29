import {
  ArrowLeft01Icon,
  ArrowLeft02Icon,
  ArrowRight01Icon,
  ArrowRight02Icon,
} from "@hugeicons/core-free-icons"
import { HugeiconsIcon, type HugeiconsIconProps } from "@hugeicons/react"

import { cn } from "@/lib/utils"

/** Figma icon size tokens (Icon/xs…xl); 14 and 18 px also appear in the design. */
const iconSizes = { xs: 12, sm: 16, md: 20, lg: 24, xl: 32 } as const

type IconSize = keyof typeof iconSizes | 14 | 18

/** CSS sizes for an explicit `size`, so it wins over a container's default `[&_svg]:size-*` rule. */
const iconSizeClasses: Record<IconSize, string> = {
  xs: "size-3",
  sm: "size-4",
  md: "size-5",
  lg: "size-6",
  xl: "size-8",
  14: "size-3.5",
  18: "size-4.5",
}

/** Directional glyphs, written in LTR terms, that flip horizontally in RTL. */
const directionalIcons = new Set<HugeiconsIconProps["icon"]>([
  ArrowLeft01Icon,
  ArrowLeft02Icon,
  ArrowRight01Icon,
  ArrowRight02Icon,
])

type IconProps = Omit<HugeiconsIconProps, "size"> & {
  size?: IconSize
  mirror?: boolean
}

/**
 * A Hugeicons Stroke Rounded glyph with the kit defaults: 20 px, stroke 1.5, currentColor, mirrored in RTL when directional.
 * Without `size` a container (Button, InputGroup, menu item) may resize it; an explicit `size` always wins.
 */
function Icon({
  icon,
  size,
  strokeWidth = 1.5,
  mirror,
  className,
  ...props
}: IconProps) {
  const pixels =
    size === undefined ? iconSizes.md : typeof size === "number" ? size : iconSizes[size]
  const shouldMirror = mirror ?? directionalIcons.has(icon)

  return (
    <HugeiconsIcon
      data-slot="icon"
      aria-hidden="true"
      focusable="false"
      icon={icon}
      size={pixels}
      strokeWidth={strokeWidth}
      color="currentColor"
      className={cn(
        "shrink-0",
        size !== undefined && iconSizeClasses[size],
        shouldMirror && "rtl:-scale-x-100",
        className
      )}
      {...props}
    />
  )
}

export { Icon, iconSizes }
export type { IconProps, IconSize }
