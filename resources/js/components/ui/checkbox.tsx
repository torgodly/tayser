import { Checkbox as CheckboxPrimitive } from "@base-ui/react/checkbox"
import { MinusSignIcon, Tick02Icon } from "@hugeicons/core-free-icons"
import { cva, type VariantProps } from "class-variance-authority"

import { Icon } from "@/components/ui/icon"
import { cn } from "@/lib/utils"

/**
 * The Figma .Checkbox Box: radius 6, 1.5 px Border/Strong on Input/Bg; md 20, lg 24 (mark 14 / 18).
 * The stroke is an inset ring because Chromium floors a 1.5 px border to 1 px.
 */
const checkboxBoxVariants = cva(
  "group/checkbox inline-flex shrink-0 items-center justify-center rounded-sm bg-field inset-ring-[1.5px] inset-ring-border-strong",
  {
    variants: {
      size: {
        default: "size-5",
        lg: "size-6",
      },
    },
    defaultVariants: { size: "default" },
  }
)

/** The Figma Checkbox: Unchecked, Checked (tick-02) or Indeterminate; hover brand border, focus ring, disabled. */
function Checkbox({
  className,
  size,
  ...props
}: CheckboxPrimitive.Root.Props & VariantProps<typeof checkboxBoxVariants>) {
  return (
    <CheckboxPrimitive.Root
      data-slot="checkbox"
      className={cn(
        checkboxBoxVariants({ size }),
        "peer relative text-primary-foreground transition-[background-color,box-shadow] duration-150 ease-standard outline-none after:absolute after:-inset-2 not-data-checked:not-data-indeterminate:hover:inset-ring-border-brand focus-visible:shadow-focus not-data-disabled:data-checked:inset-ring-transparent not-data-disabled:data-checked:bg-primary not-data-disabled:data-checked:hover:bg-primary-hover not-data-disabled:data-indeterminate:inset-ring-transparent not-data-disabled:data-indeterminate:bg-primary not-data-disabled:data-indeterminate:hover:bg-primary-hover data-disabled:pointer-events-none data-disabled:inset-ring-border-subtle data-disabled:bg-disabled data-disabled:text-icon-disabled aria-invalid:inset-ring-border-destructive",
        className
      )}
      {...props}
    >
      <CheckboxPrimitive.Indicator
        data-slot="checkbox-indicator"
        className="group/indicator grid place-content-center"
        render={(indicatorProps, state) => (
          <span {...indicatorProps}>
            <Icon
              icon={state.indeterminate ? MinusSignIcon : Tick02Icon}
              size={size === "lg" ? 18 : 14}
            />
          </span>
        )}
      />
    </CheckboxPrimitive.Root>
  )
}

export { Checkbox, checkboxBoxVariants }
