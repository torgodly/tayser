import { Loading03Icon } from "@hugeicons/core-free-icons"
import { cva, type VariantProps } from "class-variance-authority"
import { useTranslation } from "react-i18next"

import { Icon, type IconProps } from "@/components/ui/icon"
import { cn } from "@/lib/utils"

const spinnerVariants = cva("animate-spin", {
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
  defaultVariants: { tone: "current", size: "sm" },
})

type SpinnerProps = Omit<IconProps, "icon" | "size"> &
  VariantProps<typeof spinnerVariants>

/** The loading-03 spinner (Figma Spinner): brand, neutral or inverse tone at 16/24/32 px. */
function Spinner({ className, tone, size, ...props }: SpinnerProps) {
  const { t } = useTranslation("ui")

  return (
    <Icon
      data-slot="spinner"
      role="status"
      aria-label={t("loading")}
      aria-hidden={undefined}
      icon={Loading03Icon}
      className={cn(spinnerVariants({ tone, size }), className)}
      {...props}
    />
  )
}

export { Spinner, spinnerVariants }
