import {
  AlertCircleIcon,
  CheckmarkCircle02Icon,
  InformationCircleIcon,
  Loading03Icon,
} from "@hugeicons/core-free-icons"
import { Toaster as Sonner, type ToasterProps } from "sonner"

import { useDirection } from "@/components/ui/direction"
import { Icon } from "@/components/ui/icon"

/** The Figma Toast: Background/Inverse, radius 12, Shadow/LG, 420 wide; enters from the bottom and hides after 4 s; follows the page direction. */
function Toaster({ ...props }: ToasterProps) {
  const direction = useDirection()

  return (
    <Sonner
      dir={direction}
      position="bottom-center"
      duration={4000}
      gap={8}
      className="toaster group"
      icons={{
        success: <Icon icon={CheckmarkCircle02Icon} className="text-toast-icon-success" />,
        info: <Icon icon={InformationCircleIcon} className="text-icon-inverse" />,
        warning: <Icon icon={AlertCircleIcon} className="text-icon-warning" />,
        error: <Icon icon={AlertCircleIcon} className="text-toast-icon-destructive" />,
        loading: <Icon icon={Loading03Icon} className="animate-spin text-icon-inverse" />,
      }}
      toastOptions={{
        unstyled: true,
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
          closeButton: "text-icon-inverse",
        },
      }}
      style={{ "--width": "420px" } as React.CSSProperties}
      {...props}
    />
  )
}

export { Toaster }
