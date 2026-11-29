import * as React from "react"
import { Field as FieldPrimitive } from "@base-ui/react/field"
import { cva, type VariantProps } from "class-variance-authority"
import { OTPInput, OTPInputContext } from "input-otp"

import { useFieldRequired } from "@/components/ui/field"
import { onlyLatinDigits, toLatinDigits } from "@/lib/digits"
import { cn } from "@/lib/utils"

/** Latin, Arabic-Indic and Eastern Arabic-Indic digits; typed digits are stored as Latin. */
const ANY_DIGITS = "^[0-9٠-٩۰-۹]+$"

type InputOTPProps = Omit<
  React.ComponentProps<typeof OTPInput>,
  "value" | "defaultValue" | "onChange" | "pattern" | "pasteTransformer" | "render" | "children"
> & {
  children: React.ReactNode
  value?: string
  defaultValue?: string
  onChange?: (value: string) => void
  containerClassName?: string
}

/**
 * The Figma OTP Input (4 or 6 digits); digits always run left to right, even in Arabic, so arrow keys follow the slots.
 * Typed or pasted Arabic-Indic digits become Latin digits, and pasted spaces or dashes are dropped.
 * Inside a Field it is labelled and described by the Field parts.
 */
function InputOTP({
  className,
  containerClassName,
  value,
  defaultValue,
  onChange,
  id,
  disabled,
  "aria-describedby": describedBy,
  "aria-invalid": invalid,
  children,
  ...props
}: InputOTPProps) {
  const required = useFieldRequired()
  const [uncontrolledValue, setUncontrolledValue] = React.useState(
    onlyLatinDigits(defaultValue ?? "")
  )
  const currentValue = value ?? uncontrolledValue
  const inputRef = React.useRef<HTMLInputElement>(null)

  // A form reset (Inertia's `resetOnError` after a wrong code) empties the slots too, not only the hidden input.
  React.useEffect(() => {
    const form = inputRef.current?.form
    const clear = () => setUncontrolledValue("")
    form?.addEventListener("reset", clear)

    return () => form?.removeEventListener("reset", clear)
  }, [])

  return (
    <FieldPrimitive.Control
      id={id}
      disabled={disabled}
      aria-describedby={describedBy}
      aria-invalid={invalid}
      render={(htmlProps) => {
        const controlProps = htmlProps as React.InputHTMLAttributes<HTMLInputElement>

        return (
          <OTPInput
            ref={inputRef}
            data-slot="input-otp"
            id={controlProps.id}
            disabled={controlProps.disabled}
            aria-labelledby={controlProps["aria-labelledby"]}
            aria-describedby={controlProps["aria-describedby"]}
            aria-invalid={controlProps["aria-invalid"]}
            aria-required={required || undefined}
            dir="ltr"
            containerClassName={cn(
              "group/otp flex max-w-full min-w-0 items-center gap-2 has-disabled:pointer-events-none",
              containerClassName
            )}
            spellCheck={false}
            inputMode="numeric"
            pattern={ANY_DIGITS}
            pasteTransformer={onlyLatinDigits}
            value={currentValue}
            onChange={(next: string) => {
              const latin = toLatinDigits(next)
              setUncontrolledValue(latin)
              onChange?.(latin)
            }}
            className={cn("disabled:cursor-not-allowed", className)}
            {...props}
          >
            {children}
          </OTPInput>
        )
      }}
    />
  )
}

function InputOTPGroup({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="input-otp-group"
      dir="ltr"
      className={cn("flex min-w-0 items-center gap-2", className)}
      {...props}
    />
  )
}

/** The 1.5 px focused stroke is an inset ring, because Chromium floors a 1.5 px border to 1 px. */
const inputOTPSlotVariants = cva(
  "relative flex items-center justify-center border border-input bg-field font-bold text-foreground shadow-xs transition-[border-color,box-shadow] duration-150 ease-standard data-filled:border-border-strong data-[active=true]:z-10 data-[active=true]:border-0 data-[active=true]:shadow-focus data-[active=true]:inset-ring-[1.5px] data-[active=true]:inset-ring-ring group-has-disabled/otp:bg-field-disabled group-has-disabled/otp:text-disabled-foreground group-has-[input[aria-invalid=true]]/otp:border-border-destructive group-has-[input[aria-invalid=true]]/otp:text-destructive-subtle-foreground",
  {
    variants: {
      size: {
        md: "h-11 w-11 min-w-0 shrink rounded-md text-xl",
        lg: "h-14 w-13 min-w-0 shrink rounded-lg text-2xl",
      },
    },
    defaultVariants: { size: "lg" },
  }
)

/** One digit box (Figma .OTP Digit): Empty shows a dot, Filled a Heading digit (lg 24/34, md 20/30), Focused a brand stroke, ring and caret. */
function InputOTPSlot({
  index,
  size,
  className,
  ...props
}: React.ComponentProps<"div"> &
  VariantProps<typeof inputOTPSlotVariants> & { index: number }) {
  const inputOTPContext = React.useContext(OTPInputContext)
  const { char, hasFakeCaret, isActive } = inputOTPContext.slots[index] ?? {}

  return (
    <div
      data-slot="input-otp-slot"
      data-active={isActive}
      data-filled={char !== null && char !== undefined ? "" : undefined}
      className={cn(inputOTPSlotVariants({ size }), className)}
      {...props}
    >
      {char ?? (!hasFakeCaret && (
        <span aria-hidden="true" className="size-1 rounded-full bg-placeholder" />
      ))}
      {hasFakeCaret && (
        <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
          <div className="h-6 w-[1.5px] animate-caret-blink bg-ring motion-reduce:animate-none" />
        </div>
      )}
    </div>
  )
}

export { InputOTP, InputOTPGroup, InputOTPSlot }
