import * as React from "react"
import { Input as InputPrimitive } from "@base-ui/react/input"
import { cva, type VariantProps } from "class-variance-authority"

import { useFieldRequired } from "@/components/ui/field"
import { cn } from "@/lib/utils"

/** Shared field surface for Input, Textarea, Select and InputGroup (Figma Input "Field" layer). */
const fieldSurface =
  "w-full min-w-0 rounded-md border border-input bg-field text-foreground shadow-xs transition-[color,border-color,box-shadow] duration-150 ease-standard outline-none placeholder:text-placeholder hover:border-input-hover focus-visible:border-ring focus-visible:shadow-focus disabled:pointer-events-none disabled:cursor-not-allowed disabled:bg-field-disabled disabled:text-disabled-foreground disabled:shadow-none disabled:placeholder:text-disabled-foreground aria-invalid:border-border-destructive aria-invalid:focus-visible:shadow-focus-danger"

const inputVariants = cva(
  cn(
    fieldSurface,
    "file:inline-flex file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground"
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

type InputProps = Omit<React.ComponentProps<"input">, "size"> &
  VariantProps<typeof inputVariants>

/** The Figma Input field: md (h36, web) or lg (h44, mobile); hover, focus ring, disabled and aria-invalid error states. */
function Input({ className, type, size, ...props }: InputProps) {
  const required = useFieldRequired()

  return (
    <InputPrimitive
      type={type}
      aria-required={required || undefined}
      data-slot="input"
      data-size={size ?? "default"}
      className={cn(inputVariants({ size }), className)}
      {...props}
    />
  )
}

export { Input, inputVariants, fieldSurface }
