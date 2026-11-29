import {
  AlertCircleIcon,
  Cancel01Icon,
  CheckmarkCircle02Icon,
  InformationCircleIcon,
  Loading03Icon,
} from "@hugeicons/core-free-icons"
import { useTranslation } from "react-i18next"
import {
  Toaster as Sonner,
  toast as sonnerToast,
  type ExternalToast,
  type ToasterProps,
} from "sonner"

import { useDirection } from "@/components/ui/direction"
import { Icon } from "@/components/ui/icon"

/** The Figma Toast: Background/Inverse, radius 12, Shadow/LG, 420 wide; enters from the bottom and hides after 4 s; follows the page direction. */
function Toaster({ ...props }: ToasterProps) {
  const direction = useDirection()
  const { t } = useTranslation("ui")

  return (
    <Sonner
      dir={direction}
      position="bottom-center"
      duration={4000}
      gap={8}
      className="toaster group"
      customAriaLabel={t("notifications")}
      icons={{
        success: <Icon icon={CheckmarkCircle02Icon} className="text-toast-icon-success" />,
        info: <Icon icon={InformationCircleIcon} className="text-icon-inverse" />,
        warning: <Icon icon={AlertCircleIcon} className="text-icon-warning" />,
        error: <Icon icon={AlertCircleIcon} className="text-toast-icon-destructive" />,
        loading: <Icon icon={Loading03Icon} className="animate-spin text-icon-inverse motion-reduce:animate-none" />,
        close: <Icon icon={Cancel01Icon} size="sm" />,
      }}
      toastOptions={{
        unstyled: true,
        closeButtonAriaLabel: t("close"),
        classNames: {
          toast:
            "flex w-(--width) items-center gap-3 rounded-lg bg-inverse px-4 py-3 text-sm font-medium text-inverse-foreground shadow-lg",
          icon: "flex size-5 shrink-0 items-center justify-center",
          content: "flex min-w-0 flex-1 flex-col gap-0.5",
          title: "text-sm font-medium",
          description: "text-xs font-normal opacity-80",
          actionButton:
            "shrink-0 rounded-xs text-sm font-bold text-inverse-foreground opacity-90 outline-none hover:opacity-100 focus-visible:shadow-focus",
          cancelButton:
            "shrink-0 rounded-xs text-sm font-medium text-inverse-foreground opacity-80 outline-none hover:opacity-100 focus-visible:shadow-focus",
          closeButton:
            "relative order-last -ms-2 flex shrink-0 rounded-xs text-icon-inverse opacity-80 outline-none after:absolute after:-inset-1 hover:opacity-100 focus-visible:shadow-focus",
        },
      }}
      style={{ "--width": "420px" } as React.CSSProperties}
      {...props}
    />
  )
}

/**
 * A toast with an action (Undo, Retry) stays until it is used or closed, so keyboard and screen reader users
 * can reach the action in time (WCAG 2.2.1); it gets a close button for that. Other toasts hide after 4 s.
 */
function persistWhenActionable(options?: ExternalToast): ExternalToast | undefined {
  if (options?.action === undefined) {
    return options
  }

  return { duration: Number.POSITIVE_INFINITY, closeButton: true, ...options }
}

type ToastMessage = Parameters<typeof sonnerToast>[0]

/** The kit's toast API (sonner's, with persistent action toasts): `toast.info`, `toast.success`, `toast.error`, `toast.warning`. */
const toast = Object.assign(
  (message: ToastMessage, options?: ExternalToast) =>
    sonnerToast(message, persistWhenActionable(options)),
  {
    info: (message: ToastMessage, options?: ExternalToast) =>
      sonnerToast.info(message, persistWhenActionable(options)),
    success: (message: ToastMessage, options?: ExternalToast) =>
      sonnerToast.success(message, persistWhenActionable(options)),
    error: (message: ToastMessage, options?: ExternalToast) =>
      sonnerToast.error(message, persistWhenActionable(options)),
    warning: (message: ToastMessage, options?: ExternalToast) =>
      sonnerToast.warning(message, persistWhenActionable(options)),
    dismiss: sonnerToast.dismiss,
  }
)

export { Toaster, toast }
