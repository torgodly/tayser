import { Switch as SwitchPrimitive } from "@base-ui/react/switch"
import { cva, type VariantProps } from "class-variance-authority"

import { cn } from "@/lib/utils"

const switchVariants = cva(
  "peer group/switch relative inline-flex shrink-0 items-center rounded-full bg-toggle-track p-0.5 transition-colors duration-150 ease-standard outline-none after:absolute after:-inset-x-2 after:-inset-y-3 focus-visible:shadow-focus data-checked:bg-primary data-disabled:pointer-events-none data-disabled:bg-disabled data-disabled:data-checked:bg-brand-muted",
  {
    variants: {
      size: {
        default: "h-5 w-9",
        lg: "h-6 w-11",
      },
    },
    defaultVariants: { size: "default" },
  }
)

/** The Figma Toggle Switch: md 36×20 / lg 44×24; the knob starts at the inline start and moves to the end when on. */
function Switch({
  className,
  size,
  ...props
}: SwitchPrimitive.Root.Props & VariantProps<typeof switchVariants>) {
  return (
    <SwitchPrimitive.Root
      data-slot="switch"
      className={cn(switchVariants({ size }), className)}
      {...props}
    >
      <SwitchPrimitive.Thumb
        data-slot="switch-thumb"
        className="pointer-events-none block aspect-square h-full rounded-full bg-toggle-knob shadow-sm transition-transform duration-150 ease-standard group-data-checked/switch:translate-x-full rtl:group-data-checked/switch:-translate-x-full"
      />
    </SwitchPrimitive.Root>
  )
}

export { Switch }
