import { Toggle as TogglePrimitive } from "@base-ui/react/toggle"
import { ToggleGroup as ToggleGroupPrimitive } from "@base-ui/react/toggle-group"
import { cva, type VariantProps } from "class-variance-authority"

import { cn } from "@/lib/utils"

const segmentedControlVariants = cva(
  "group/segmented flex h-10 w-full items-stretch gap-0.5 rounded-full bg-segmented-track p-0.75",
  {
    variants: {
      size: {
        default: "text-xs",
        lg: "text-sm",
      },
    },
    defaultVariants: { size: "default" },
  }
)

/** The Figma Segmented Control: one of 2–4 equal options on a full-radius track; the active segment is Background/Brand. */
function SegmentedControl({
  className,
  size,
  ...props
}: ToggleGroupPrimitive.Props & VariantProps<typeof segmentedControlVariants>) {
  return (
    <ToggleGroupPrimitive
      data-slot="segmented-control"
      className={cn(segmentedControlVariants({ size }), className)}
      {...props}
    />
  )
}

/** One segment: Text/Secondary, or Segmented/Active-Fg on Background/Brand when pressed. */
function SegmentedControlItem({ className, ...props }: TogglePrimitive.Props) {
  return (
    <TogglePrimitive
      data-slot="segmented-control-item"
      className={cn(
        "flex min-w-0 flex-1 items-center justify-center rounded-full px-3 font-medium whitespace-nowrap text-foreground-secondary transition-colors duration-150 ease-standard outline-none hover:text-foreground focus-visible:shadow-focus data-pressed:bg-primary data-pressed:text-segmented-active-foreground disabled:pointer-events-none disabled:text-disabled-foreground",
        className
      )}
      {...props}
    />
  )
}

export { SegmentedControl, SegmentedControlItem }
