import * as React from "react"
import { cva, type VariantProps } from "class-variance-authority"
import { OTPInput, OTPInputContext, REGEXP_ONLY_DIGITS } from "input-otp"

import { cn } from "@/lib/utils"

/** The Figma OTP Input (4 or 6 digits); digits always run left to right, even in Arabic. */
function InputOTP({
  className,
  containerClassName,
  ...props
}: React.ComponentProps<typeof OTPInput> & {
  containerClassName?: string
}) {
  return (
    <OTPInput
      data-slot="input-otp"
      containerClassName={cn(
        "group/otp flex items-center gap-2 has-disabled:pointer-events-none",
        containerClassName
      )}
      spellCheck={false}
      inputMode="numeric"
      pattern={REGEXP_ONLY_DIGITS}
      className={cn("disabled:cursor-not-allowed", className)}
      {...props}
    />
  )
}

function InputOTPGroup({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="input-otp-group"
      dir="ltr"
      className={cn("flex items-center gap-2", className)}
      {...props}
    />
  )
}

const inputOTPSlotVariants = cva(
  "relative flex items-center justify-center border border-input bg-field text-2xl font-bold text-foreground transition-[border-color,box-shadow] duration-150 ease-standard data-filled:border-border-strong data-[active=true]:z-10 data-[active=true]:border-[1.5px] data-[active=true]:border-ring data-[active=true]:shadow-focus group-has-disabled/otp:bg-field-disabled group-has-disabled/otp:text-disabled-foreground group-has-[input[aria-invalid=true]]/otp:border-border-destructive group-has-[input[aria-invalid=true]]/otp:text-destructive-subtle-foreground group-has-[input[aria-invalid=true]]/otp:shadow-none",
  {
    variants: {
      size: {
        md: "size-11 rounded-md",
        lg: "h-14 w-13 rounded-lg",
      },
    },
    defaultVariants: { size: "lg" },
  }
)

/** One digit box (Figma .OTP Digit): Empty shows a dot, Filled a Heading/LG digit, Focused a brand border, ring and caret. */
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
