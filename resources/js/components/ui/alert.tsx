import * as React from "react"
import {
  AlertCircleIcon,
  Cancel01Icon,
  CheckmarkCircle02Icon,
  Clock01Icon,
  InformationCircleIcon,
} from "@hugeicons/core-free-icons"
import { cva, type VariantProps } from "class-variance-authority"
import { useTranslation } from "react-i18next"

import { Icon, type IconProps } from "@/components/ui/icon"
import { cn } from "@/lib/utils"

const alertVariants = cva(
  "group/alert relative flex w-full gap-3 rounded-lg border px-4 text-start",
  {
    variants: {
      tone: {
        info: "border-border-info bg-info-subtle [--alert-icon:var(--icon-info)]",
        success: "border-border-success bg-success-subtle [--alert-icon:var(--icon-success)]",
        warning: "border-border-warning bg-warning-subtle [--alert-icon:var(--icon-warning)]",
        danger: "border-border-destructive-subtle bg-destructive-subtle [--alert-icon:var(--icon-destructive)]",
      },
      layout: {
        default: "items-start py-3.5",
        inline: "items-center py-2.5",
      },
    },
    defaultVariants: { tone: "info", layout: "default" },
  }
)

const toneIcons = {
  info: InformationCircleIcon,
  success: CheckmarkCircle02Icon,
  warning: Clock01Icon,
  danger: AlertCircleIcon,
} as const

type AlertProps = React.ComponentProps<"div"> &
  VariantProps<typeof alertVariants> & {
    icon?: IconProps["icon"]
    onClose?: () => void
    /** An urgent message shown in response to an action (a failed payment): announced assertively (`role="alert"`). */
    urgent?: boolean
  }

/**
 * The Figma Alert: Info/Success/Warning/Danger, single line or with description and actions, optionally closable.
 * It is a polite `status` region; only an `urgent` alert interrupts the screen reader.
 */
function Alert({
  className,
  tone,
  layout,
  icon,
  onClose,
  urgent = false,
  children,
  ...props
}: AlertProps) {
  const { t } = useTranslation("ui")

  return (
    <div
      data-slot="alert"
      data-tone={tone ?? "info"}
      data-layout={layout ?? "default"}
      role={urgent ? "alert" : "status"}
      className={cn(alertVariants({ tone, layout }), className)}
      {...props}
    >
      <Icon icon={icon ?? toneIcons[tone ?? "info"]} className="text-(--alert-icon) group-data-[layout=default]/alert:mt-px" />
      <div className="flex min-w-0 flex-1 flex-col gap-1">{children}</div>
      {onClose !== undefined && (
        <button
          type="button"
          aria-label={t("close")}
          onClick={onClose}
          className="relative flex rounded-xs text-icon-tertiary outline-none after:absolute after:-inset-1 hover:text-icon focus-visible:shadow-focus"
        >
          <Icon icon={Cancel01Icon} size="sm" />
        </button>
      )}
    </div>
  )
}

/** Body/MD/Bold, Text/Primary. */
function AlertTitle({ className, ...props }: React.ComponentProps<"p">) {
  return (
    <p
      data-slot="alert-title"
      className={cn("text-sm font-bold text-foreground", className)}
      {...props}
    />
  )
}

/** Body/MD/Regular, Text/Secondary. */
function AlertDescription({ className, ...props }: React.ComponentProps<"p">) {
  return (
    <p
      data-slot="alert-description"
      className={cn("text-sm text-foreground-secondary", className)}
      {...props}
    />
  )
}

/** The actions row: pt 6, gap 16. */
function AlertActions({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="alert-actions"
      className={cn("flex items-center gap-4 pt-1.5", className)}
      {...props}
    />
  )
}

const alertActionVariants = cva(
  "rounded-xs text-xs outline-none focus-visible:shadow-focus",
  {
    variants: {
      variant: {
        primary:
          "font-bold text-brand-subtle-foreground group-data-[tone=danger]/alert:text-destructive-subtle-foreground",
        secondary: "font-medium text-muted-foreground",
      },
    },
    defaultVariants: { variant: "primary" },
  }
)

/** A text action: primary (Body/SM/Bold, Text/Brand; Text/Danger in a Danger alert) or secondary (Body/SM/Medium, Text/Tertiary). */
function AlertAction({
  className,
  variant,
  type = "button",
  ...props
}: React.ComponentProps<"button"> & VariantProps<typeof alertActionVariants>) {
  return (
    <button
      type={type}
      data-slot="alert-action"
      className={cn(alertActionVariants({ variant }), className)}
      {...props}
    />
  )
}

export { Alert, AlertTitle, AlertDescription, AlertActions, AlertAction, alertActionVariants, alertVariants }
