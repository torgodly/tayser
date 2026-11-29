import * as React from "react"
import { Dialog as SheetPrimitive } from "@base-ui/react/dialog"

import { DialogCloseButton, DialogOverlay, useModalPopup } from "@/components/ui/dialog"
import { cn } from "@/lib/utils"

function Sheet({ ...props }: SheetPrimitive.Root.Props) {
  return <SheetPrimitive.Root data-slot="sheet" {...props} />
}

function SheetTrigger({ ...props }: SheetPrimitive.Trigger.Props) {
  return <SheetPrimitive.Trigger data-slot="sheet-trigger" {...props} />
}

function SheetClose({ ...props }: SheetPrimitive.Close.Props) {
  return <SheetPrimitive.Close data-slot="sheet-close" {...props} />
}

/** The Figma Drawer: a 480 px side panel at the inline end (left in RTL), Surface, Shadow/XL; slides in (slow · enter). */
function SheetContent({
  className,
  children,
  side = "inline-end",
  showCloseButton = true,
  modal = true,
  ...props
}: SheetPrimitive.Popup.Props & {
  side?: "inline-start" | "inline-end"
  showCloseButton?: boolean
  /** Match the Sheet root's `modal`; a modal sheet makes the rest of the page inert. */
  modal?: boolean
}) {
  const popupRef = useModalPopup(modal)

  return (
    <SheetPrimitive.Portal>
      <DialogOverlay />
      <SheetPrimitive.Popup
        ref={popupRef}
        aria-modal={modal || undefined}
        data-slot="sheet-content"
        data-side={side}
        className={cn(
          "fixed inset-y-0 z-50 flex w-full max-w-120 flex-col bg-surface text-foreground shadow-xl outline-none transition-[translate,opacity] duration-400 ease-enter data-ending-style:ease-exit",
          "data-[side=inline-end]:end-0 data-[side=inline-start]:start-0",
          "ltr:data-[side=inline-end]:data-ending-style:translate-x-full ltr:data-[side=inline-end]:data-starting-style:translate-x-full rtl:data-[side=inline-end]:data-ending-style:-translate-x-full rtl:data-[side=inline-end]:data-starting-style:-translate-x-full",
          "ltr:data-[side=inline-start]:data-ending-style:-translate-x-full ltr:data-[side=inline-start]:data-starting-style:-translate-x-full rtl:data-[side=inline-start]:data-ending-style:translate-x-full rtl:data-[side=inline-start]:data-starting-style:translate-x-full",
          "motion-reduce:data-ending-style:translate-x-0 motion-reduce:data-ending-style:opacity-0 motion-reduce:data-starting-style:translate-x-0 motion-reduce:data-starting-style:opacity-0",
          className
        )}
        {...props}
      >
        {children}
        {showCloseButton && <DialogCloseButton />}
      </SheetPrimitive.Popup>
    </SheetPrimitive.Portal>
  )
}

/** Header: pt 20, pb 16, px 24, Border/Subtle below; title Heading/SM, subtitle Body/MD/Regular. */
function SheetHeader({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="sheet-header"
      className={cn(
        "flex flex-col gap-1.5 border-b border-border-subtle px-6 pt-5 pb-4 pe-14",
        className
      )}
      {...props}
    />
  )
}

/** Scrolling body: px 24, py 20, gap 16. */
function SheetBody({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="sheet-body"
      className={cn("flex flex-1 flex-col gap-4 overflow-y-auto px-6 py-5", className)}
      {...props}
    />
  )
}

/** Footer: Border/Subtle above, pt 16, pb 20, px 24, gap 12; primary first at the inline start. */
function SheetFooter({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="sheet-footer"
      className={cn(
        "flex flex-wrap items-center gap-3 border-t border-border-subtle px-6 pt-4 pb-5",
        className
      )}
      {...props}
    />
  )
}

function SheetTitle({ className, ...props }: SheetPrimitive.Title.Props) {
  return (
    <SheetPrimitive.Title
      data-slot="sheet-title"
      className={cn("text-lg font-bold text-foreground", className)}
      {...props}
    />
  )
}

function SheetDescription({ className, ...props }: SheetPrimitive.Description.Props) {
  return (
    <SheetPrimitive.Description
      data-slot="sheet-description"
      className={cn("text-sm text-foreground-secondary", className)}
      {...props}
    />
  )
}

export {
  Sheet,
  SheetBody,
  SheetClose,
  SheetContent,
  SheetDescription,
  SheetFooter,
  SheetHeader,
  SheetTitle,
  SheetTrigger,
}
