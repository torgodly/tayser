import * as React from "react"
import { Dialog as DialogPrimitive } from "@base-ui/react/dialog"
import { Cancel01Icon } from "@hugeicons/core-free-icons"
import { cva, type VariantProps } from "class-variance-authority"
import { useTranslation } from "react-i18next"

import { Icon } from "@/components/ui/icon"
import { useInertOutside } from "@/hooks/use-inert-outside"
import { cn } from "@/lib/utils"

function Dialog({ ...props }: DialogPrimitive.Root.Props) {
  return <DialogPrimitive.Root data-slot="dialog" {...props} />
}

function DialogTrigger({ ...props }: DialogPrimitive.Trigger.Props) {
  return <DialogPrimitive.Trigger data-slot="dialog-trigger" {...props} />
}

function DialogPortal({ ...props }: DialogPrimitive.Portal.Props) {
  return <DialogPrimitive.Portal data-slot="dialog-portal" {...props} />
}

function DialogClose({ ...props }: DialogPrimitive.Close.Props) {
  return <DialogPrimitive.Close data-slot="dialog-close" {...props} />
}

/** Background/Overlay behind dialogs and sheets. */
function DialogOverlay({ className, ...props }: DialogPrimitive.Backdrop.Props) {
  return (
    <DialogPrimitive.Backdrop
      forceRender
      data-slot="dialog-overlay"
      className={cn(
        "fixed inset-0 isolate z-50 bg-overlay transition-opacity duration-250 ease-enter data-ending-style:opacity-0 data-starting-style:opacity-0",
        className
      )}
      {...props}
    />
  )
}

/** The header close's classes, shared with AlertDialog: 20 px cancel-01 at the inline end, 24 px hit area. */
const dialogCloseButtonClasses =
  "absolute end-5.5 top-4.5 flex size-6 items-center justify-center rounded-xs text-icon-tertiary outline-none hover:text-icon focus-visible:shadow-focus"

/** The 20 px cancel-01 close button at the header's inline end, in a 24 px box (the target size, QA MW0-37). */
function DialogCloseButton({ className }: { className?: string }) {
  const { t } = useTranslation("ui")

  return (
    <DialogPrimitive.Close
      data-slot="dialog-close"
      aria-label={t("close")}
      className={cn(dialogCloseButtonClasses, className)}
    >
      <Icon icon={Cancel01Icon} />
    </DialogPrimitive.Close>
  )
}

/** The Figma Dialog window classes, shared with AlertDialog: 480 wide, Surface, radius 16, Shadow/XL; fades and scales 0.96 → 1 (normal · enter), fade only with reduced motion. */
const dialogWindow = cn(
  "fixed start-1/2 top-1/2 z-50 flex max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-120 -translate-y-1/2 flex-col overflow-hidden rounded-xl bg-surface text-foreground shadow-xl outline-none ltr:-translate-x-1/2 rtl:translate-x-1/2",
  "transition-[opacity,scale] duration-250 ease-enter data-ending-style:scale-96 data-ending-style:opacity-0 data-starting-style:scale-96 data-starting-style:opacity-0 motion-reduce:data-ending-style:scale-100 motion-reduce:data-starting-style:scale-100"
)

/**
 * A modal popup element: `aria-modal` and everything outside it inert while it is open (APG modal dialog).
 * Returns the ref callback for the popup.
 */
function useModalPopup(modal: boolean): (node: HTMLElement | null) => void {
  const [popup, setPopup] = React.useState<HTMLElement | null>(null)
  useInertOutside(modal ? popup : null)

  return setPopup
}

/** The Figma Dialog window; modal by default, with the rest of the page inert while it is open. `overlayClassName` restyles the overlay (a tour draws its own spotlight). */
function DialogContent({
  className,
  children,
  showCloseButton = true,
  modal = true,
  overlayClassName,
  ...props
}: DialogPrimitive.Popup.Props & { showCloseButton?: boolean; modal?: boolean; overlayClassName?: string }) {
  const popupRef = useModalPopup(modal)

  return (
    <DialogPortal>
      <DialogOverlay className={overlayClassName} />
      <DialogPrimitive.Popup
        ref={popupRef}
        data-slot="dialog-content"
        aria-modal={modal || undefined}
        className={cn(dialogWindow, className)}
        {...props}
      >
        {children}
        {showCloseButton && <DialogCloseButton />}
      </DialogPrimitive.Popup>
    </DialogPortal>
  )
}

/** Header: pt 20, px 24, gap 12; media at the start, text column, room for the close button. */
function DialogHeader({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="dialog-header"
      className={cn("flex items-start gap-3 px-6 pt-5 pe-14", className)}
      {...props}
    />
  )
}

const dialogMediaVariants = cva(
  "flex size-11 shrink-0 items-center justify-center rounded-full [&_svg:not([class*='size-'])]:size-5.5",
  {
    variants: {
      tone: {
        brand: "bg-brand-subtle text-icon-brand",
        success: "bg-success-subtle text-icon-success",
        info: "bg-info-subtle text-icon-info",
        danger: "bg-destructive-subtle text-icon-destructive",
      },
    },
    defaultVariants: { tone: "info" },
  }
)

/** The 44 px tone circle with a 22 px icon (Confirm: info, Destructive: danger, Success: success). */
function DialogMedia({
  className,
  tone,
  ...props
}: React.ComponentProps<"div"> & VariantProps<typeof dialogMediaVariants>) {
  return (
    <div
      data-slot="dialog-media"
      className={cn(dialogMediaVariants({ tone }), className)}
      {...props}
    />
  )
}

function DialogText({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="dialog-text"
      className={cn("flex min-w-0 flex-1 flex-col gap-1.5", className)}
      {...props}
    />
  )
}

function DialogBody({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="dialog-body"
      className={cn("flex flex-col gap-4 overflow-y-auto px-6 pt-4", className)}
      {...props}
    />
  )
}

/** Footer: pt 16, pb 20, px 24, gap 12; the primary action comes first, at the inline start. */
function DialogFooter({
  className,
  bordered = false,
  ...props
}: React.ComponentProps<"div"> & { bordered?: boolean }) {
  return (
    <div
      data-slot="dialog-footer"
      className={cn(
        "flex flex-wrap items-center gap-3 px-6 pt-4 pb-5",
        bordered && "mt-4 border-t border-border-subtle",
        className
      )}
      {...props}
    />
  )
}

/** Heading/SM, Text/Primary. */
function DialogTitle({ className, ...props }: DialogPrimitive.Title.Props) {
  return (
    <DialogPrimitive.Title
      data-slot="dialog-title"
      className={cn("text-lg font-bold text-foreground", className)}
      {...props}
    />
  )
}

/** Body/MD/Regular, Text/Secondary. */
function DialogDescription({ className, ...props }: DialogPrimitive.Description.Props) {
  return (
    <DialogPrimitive.Description
      data-slot="dialog-description"
      className={cn("text-sm text-foreground-secondary", className)}
      {...props}
    />
  )
}

export {
  dialogCloseButtonClasses,
  dialogWindow,
  useModalPopup,
  Dialog,
  DialogBody,
  DialogClose,
  DialogCloseButton,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogMedia,
  DialogOverlay,
  DialogPortal,
  DialogText,
  DialogTitle,
  DialogTrigger,
}
