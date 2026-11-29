import * as React from "react"
import { AlertDialog as AlertDialogPrimitive } from "@base-ui/react/alert-dialog"
import { Cancel01Icon } from "@hugeicons/core-free-icons"
import { useTranslation } from "react-i18next"

import { Button } from "@/components/ui/button"
import {
  DialogOverlay,
  dialogCloseButtonClasses,
  dialogWindow,
  useModalPopup,
} from "@/components/ui/dialog"
import { Icon } from "@/components/ui/icon"
import { cn } from "@/lib/utils"

function AlertDialog({ ...props }: AlertDialogPrimitive.Root.Props) {
  return <AlertDialogPrimitive.Root data-slot="alert-dialog" {...props} />
}

function AlertDialogTrigger({ ...props }: AlertDialogPrimitive.Trigger.Props) {
  return <AlertDialogPrimitive.Trigger data-slot="alert-dialog-trigger" {...props} />
}

/**
 * The Figma Dialog Type=Destructive as an `alertdialog`: modal, the page behind it inert, no close on outside press,
 * and focus starts on the safe action (`AlertDialogCancel`) so Enter never confirms by accident.
 * Compose it with DialogHeader, DialogMedia, DialogText and DialogFooter.
 */
function AlertDialogContent({
  className,
  children,
  initialFocus,
  showCloseButton = true,
  ...props
}: AlertDialogPrimitive.Popup.Props & { showCloseButton?: boolean }) {
  const popupRef = React.useRef<HTMLElement | null>(null)
  const markModal = useModalPopup(true)

  return (
    <AlertDialogPrimitive.Portal>
      <DialogOverlay />
      <AlertDialogPrimitive.Popup
        ref={(node: HTMLElement | null) => {
          popupRef.current = node
          markModal(node)
        }}
        data-slot="alert-dialog-content"
        aria-modal
        initialFocus={
          initialFocus ??
          (() =>
            popupRef.current?.querySelector<HTMLElement>("[data-slot=alert-dialog-cancel]") ??
            true)
        }
        className={cn(dialogWindow, className)}
        {...props}
      >
        {children}
        {showCloseButton && <AlertDialogCloseButton />}
      </AlertDialogPrimitive.Popup>
    </AlertDialogPrimitive.Portal>
  )
}

/** The header close (319:265): 20 px cancel-01 at the inline end; Escape and the safe action close it too. */
function AlertDialogCloseButton() {
  const { t } = useTranslation("ui")

  return (
    <AlertDialogPrimitive.Close
      data-slot="alert-dialog-close-button"
      aria-label={t("close")}
      className={dialogCloseButtonClasses}
    >
      <Icon icon={Cancel01Icon} />
    </AlertDialogPrimitive.Close>
  )
}

/** Heading/SM, Text/Primary; names the alert dialog. */
function AlertDialogTitle({ className, ...props }: AlertDialogPrimitive.Title.Props) {
  return (
    <AlertDialogPrimitive.Title
      data-slot="alert-dialog-title"
      className={cn("text-lg font-bold text-foreground", className)}
      {...props}
    />
  )
}

/** Body/MD/Regular, Text/Secondary; describes the consequence. */
function AlertDialogDescription({
  className,
  ...props
}: AlertDialogPrimitive.Description.Props) {
  return (
    <AlertDialogPrimitive.Description
      data-slot="alert-dialog-description"
      className={cn("text-sm text-foreground-secondary", className)}
      {...props}
    />
  )
}

/** Closes the alert dialog; render the destructive confirmation through it. */
function AlertDialogClose({ ...props }: AlertDialogPrimitive.Close.Props) {
  return <AlertDialogPrimitive.Close data-slot="alert-dialog-close" {...props} />
}

/** The safe action ("تراجع"): closes the dialog and receives the initial focus. Outline by default. */
function AlertDialogCancel({
  variant = "outline",
  ...props
}: React.ComponentProps<typeof Button>) {
  return (
    <AlertDialogPrimitive.Close
      data-slot="alert-dialog-cancel"
      render={<Button variant={variant} {...props} />}
    />
  )
}

export {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogClose,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogTitle,
  AlertDialogTrigger,
}
