import { Radio as RadioPrimitive } from "@base-ui/react/radio"
import { RadioGroup as RadioGroupPrimitive } from "@base-ui/react/radio-group"
import { cva, type VariantProps } from "class-variance-authority"

import { cn } from "@/lib/utils"

function RadioGroup({ className, ...props }: RadioGroupPrimitive.Props) {
  return (
    <RadioGroupPrimitive
      data-slot="radio-group"
      className={cn("flex w-full flex-col gap-3", className)}
      {...props}
    />
  )
}

const radioVariants = cva(
  "group/radio peer relative inline-flex shrink-0 items-center justify-center rounded-full bg-field inset-ring-[1.5px] inset-ring-border-strong transition-[background-color,box-shadow] duration-150 ease-standard outline-none after:absolute after:-inset-2 hover:inset-ring-border-brand focus-visible:shadow-focus not-data-disabled:data-checked:inset-ring-transparent not-data-disabled:data-checked:bg-primary not-data-disabled:data-checked:hover:bg-primary-hover data-disabled:pointer-events-none data-disabled:inset-ring-border-subtle data-disabled:bg-disabled",
  {
    variants: {
      size: {
        default: "size-5 [--radio-dot:--spacing(2)]",
        lg: "size-6 [--radio-dot:--spacing(2.5)]",
      },
    },
    defaultVariants: { size: "default" },
  }
)

/** The Figma .Radio Dot: md 20 / lg 24, 1.5 px Border/Strong (an inset ring, as Chromium floors 1.5 px borders); On = Background/Brand with a white dot (8 / 10 px). */
function RadioGroupItem({
  className,
  size,
  ...props
}: RadioPrimitive.Root.Props & VariantProps<typeof radioVariants>) {
  return (
    <RadioPrimitive.Root
      data-slot="radio-group-item"
      className={cn(radioVariants({ size }), className)}
      {...props}
    >
      <RadioPrimitive.Indicator
        data-slot="radio-group-indicator"
        className="size-(--radio-dot) rounded-full bg-primary-foreground group-data-disabled/radio:bg-icon-disabled"
      />
    </RadioPrimitive.Root>
  )
}

export { RadioGroup, RadioGroupItem }
