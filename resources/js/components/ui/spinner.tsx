import { cva, type VariantProps } from "class-variance-authority"
import { useTranslation } from "react-i18next"

import { cn } from "@/lib/utils"

const spinnerVariants = cva("shrink-0 animate-spin motion-reduce:animate-none", {
  variants: {
    tone: {
      current: "",
      brand: "text-icon-brand",
      neutral: "text-icon-secondary",
      inverse: "text-icon-inverse",
    },
    size: {
      sm: "size-4",
      md: "size-6",
      lg: "size-8",
    },
  },
  defaultVariants: { tone: "brand", size: "sm" },
})

/** Track colour per tone: Border/Default under a brand or neutral arc; a 30 % white track under the inverse arc (kit default, confirm). */
const trackVariants = cva("", {
  variants: {
    tone: {
      current: "stroke-current opacity-30",
      brand: "stroke-border",
      neutral: "stroke-border",
      inverse: "stroke-current opacity-30",
    },
  },
  defaultVariants: { tone: "brand" },
})

/** The ring is drawn on a 32 px grid: radius 14, stroke 4 (16 → 2 px, 24 → 3 px, 32 → 4 px), arc a third of the ring from 12 o'clock. */
const RADIUS = 14
const CIRCUMFERENCE = 2 * Math.PI * RADIUS
const ARC = CIRCUMFERENCE / 3

type SpinnerProps = Omit<React.ComponentProps<"svg">, "children"> &
  VariantProps<typeof spinnerVariants>

/** The Figma Spinner (317:69): a Border/Default track with a rotating Icon/<tone> arc at 16/24/32 px; announced as "loading". */
function Spinner({ className, tone, size, ...props }: SpinnerProps) {
  const { t } = useTranslation("ui")

  return (
    <svg
      data-slot="spinner"
      role="status"
      aria-label={t("loading")}
      viewBox="0 0 32 32"
      fill="none"
      className={cn(spinnerVariants({ tone, size }), className)}
      {...props}
    >
      <circle cx="16" cy="16" r={RADIUS} strokeWidth="4" className={trackVariants({ tone })} />
      <circle
        cx="16"
        cy="16"
        r={RADIUS}
        strokeWidth="4"
        stroke="currentColor"
        strokeLinecap="round"
        strokeDasharray={`${ARC} ${CIRCUMFERENCE}`}
        transform="rotate(-90 16 16)"
      />
    </svg>
  )
}

export { Spinner, spinnerVariants }
