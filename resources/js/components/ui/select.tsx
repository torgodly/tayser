import * as React from "react"
import { Select as SelectPrimitive } from "@base-ui/react/select"
import { ArrowDown01Icon, ArrowUp01Icon, Tick02Icon } from "@hugeicons/core-free-icons"
import { cva, type VariantProps } from "class-variance-authority"

import { useFieldRequired } from "@/components/ui/field"
import { Icon } from "@/components/ui/icon"
import { fieldSurface } from "@/components/ui/input"
import { menuItem, menuItemSelected, menuSurface } from "@/components/ui/menu-styles"
import { cn } from "@/lib/utils"

const Select = SelectPrimitive.Root

function SelectGroup({ className, ...props }: SelectPrimitive.Group.Props) {
  return (
    <SelectPrimitive.Group
      data-slot="select-group"
      className={cn("flex flex-col gap-0.5", className)}
      {...props}
    />
  )
}

function SelectValue({ className, ...props }: SelectPrimitive.Value.Props) {
  return (
    <SelectPrimitive.Value
      data-slot="select-value"
      className={cn("flex-1 truncate text-start data-placeholder:text-placeholder", className)}
      {...props}
    />
  )
}

const selectTriggerVariants = cva(
  cn(
    fieldSurface,
    "flex items-center gap-2 whitespace-nowrap data-popup-open:border-ring data-popup-open:shadow-focus disabled:shadow-xs data-disabled:shadow-xs [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4 [&_svg:not([class*='text-'])]:text-icon-secondary data-disabled:[&_svg]:text-icon-disabled! data-disabled:[&_[data-placeholder]]:text-disabled-foreground"
  ),
  {
    variants: {
      size: {
        default: "h-9 px-2.5 text-sm",
        lg: "h-11 px-3 text-base",
      },
    },
    defaultVariants: { size: "default" },
  }
)

/** The Figma Select field: Input surface with a 16 px chevron at the end (arrow-up-01 while open); disabled keeps Shadow/XS with Icon/Disabled icons. */
function SelectTrigger({
  className,
  size,
  children,
  ...props
}: SelectPrimitive.Trigger.Props & VariantProps<typeof selectTriggerVariants>) {
  const required = useFieldRequired()

  return (
    <SelectPrimitive.Trigger
      data-slot="select-trigger"
      aria-required={required || undefined}
      data-size={size ?? "default"}
      className={cn(selectTriggerVariants({ size }), className)}
      {...props}
    >
      {children}
      <SelectPrimitive.Icon
        className="flex text-icon-secondary in-data-disabled:text-icon-disabled"
        render={(iconProps, state) => (
          <span {...iconProps}>
            <Icon icon={state.open ? ArrowUp01Icon : ArrowDown01Icon} size="sm" />
          </span>
        )}
      />
    </SelectPrimitive.Trigger>
  )
}

function SelectContent({
  className,
  children,
  side = "bottom",
  sideOffset = 4,
  align = "center",
  alignOffset = 0,
  alignItemWithTrigger = false,
  ...props
}: SelectPrimitive.Popup.Props &
  Pick<
    SelectPrimitive.Positioner.Props,
    "align" | "alignOffset" | "side" | "sideOffset" | "alignItemWithTrigger"
  >) {
  return (
    <SelectPrimitive.Portal>
      <SelectPrimitive.Positioner
        side={side}
        sideOffset={sideOffset}
        align={align}
        alignOffset={alignOffset}
        alignItemWithTrigger={alignItemWithTrigger}
        className="isolate z-50"
      >
        <SelectPrimitive.Popup
          data-slot="select-content"
          className={cn(
            menuSurface,
            "max-h-(--available-height) w-(--anchor-width) origin-(--transform-origin) overflow-x-hidden overflow-y-auto",
            className
          )}
          {...props}
        >
          <SelectPrimitive.List className="flex flex-col gap-0.5">
            {children}
          </SelectPrimitive.List>
        </SelectPrimitive.Popup>
      </SelectPrimitive.Positioner>
    </SelectPrimitive.Portal>
  )
}

function SelectLabel({ className, ...props }: SelectPrimitive.GroupLabel.Props) {
  return (
    <SelectPrimitive.GroupLabel
      data-slot="select-label"
      className={cn("px-2.5 py-1 text-xs font-medium text-muted-foreground", className)}
      {...props}
    />
  )
}

/** A Menu Item; the selected one turns Brand-Subtle with a tick-02 at the end. */
function SelectItem({ className, children, ...props }: SelectPrimitive.Item.Props) {
  return (
    <SelectPrimitive.Item
      data-slot="select-item"
      className={cn(menuItem, menuItemSelected, className)}
      {...props}
    >
      <SelectPrimitive.ItemText className="flex flex-1 items-center gap-2.5 whitespace-nowrap">
        {children}
      </SelectPrimitive.ItemText>
      <SelectPrimitive.ItemIndicator className="flex">
        <Icon icon={Tick02Icon} size="sm" className="text-icon-brand" />
      </SelectPrimitive.ItemIndicator>
    </SelectPrimitive.Item>
  )
}

function SelectSeparator({ className, ...props }: SelectPrimitive.Separator.Props) {
  return (
    <SelectPrimitive.Separator
      data-slot="select-separator"
      className={cn("-mx-1.5 my-1 h-px bg-border-subtle", className)}
      {...props}
    />
  )
}

export {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectLabel,
  SelectSeparator,
  SelectTrigger,
  SelectValue,
}
