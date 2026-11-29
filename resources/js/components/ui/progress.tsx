import { Progress as ProgressPrimitive } from "@base-ui/react/progress"
import { cva, type VariantProps } from "class-variance-authority"
import { useTranslation } from "react-i18next"

import { formatPercent } from "@/lib/format"

import { cn } from "@/lib/utils"

const progressTrackVariants = cva(
  "relative flex w-full overflow-hidden rounded-full bg-muted",
  {
    variants: {
      size: {
        default: "h-2",
        sm: "h-1",
      },
    },
    defaultVariants: { size: "default" },
  }
)

const progressIndicatorVariants = cva(
  "h-full rounded-full transition-[width] duration-250 ease-standard",
  {
    variants: {
      tone: {
        brand: "bg-primary",
        warning: "bg-warning",
        danger: "bg-destructive",
      },
    },
    defaultVariants: { tone: "brand" },
  }
)

type ProgressProps = ProgressPrimitive.Root.Props &
  VariantProps<typeof progressTrackVariants> &
  VariantProps<typeof progressIndicatorVariants>

/** The Figma Progress Bar: Brand (normal progress), Warning or Danger (limit usage); md 8 px or sm 4 px; fills from the inline start. */
function Progress({ className, children, size, tone, ...props }: ProgressProps) {
  const { i18n } = useTranslation()

  return (
    <ProgressPrimitive.Root
      data-slot="progress"
      getAriaValueText={(formatted, value) =>
        value === null ? formatted : formatPercent(value, i18n.language)
      }
      className={cn("flex w-full flex-col gap-2", className)}
      {...props}
    >
      {children}
      <ProgressPrimitive.Track
        data-slot="progress-track"
        className={progressTrackVariants({ size })}
      >
        <ProgressPrimitive.Indicator
          data-slot="progress-indicator"
          className={progressIndicatorVariants({ tone })}
        />
      </ProgressPrimitive.Track>
    </ProgressPrimitive.Root>
  )
}

function ProgressLabel({ className, ...props }: ProgressPrimitive.Label.Props) {
  return (
    <ProgressPrimitive.Label
      data-slot="progress-label"
      className={cn("text-xs font-medium text-foreground-secondary", className)}
      {...props}
    />
  )
}

export { Progress, ProgressLabel }
