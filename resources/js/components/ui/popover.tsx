import * as React from "react"
import { Popover as PopoverPrimitive } from "@base-ui/react/popover"
import { Cancel01Icon } from "@hugeicons/core-free-icons"
import { useTranslation } from "react-i18next"

import { Icon } from "@/components/ui/icon"
import { cn } from "@/lib/utils"

function Popover({ ...props }: PopoverPrimitive.Root.Props) {
  return <PopoverPrimitive.Root data-slot="popover" {...props} />
}

function PopoverTrigger({ ...props }: PopoverPrimitive.Trigger.Props) {
  return <PopoverPrimitive.Trigger data-slot="popover-trigger" {...props} />
}

/** The Figma Popover: 300 wide, Surface, 1 px Border/Default, radius 12, padding 16, gap 12, Shadow/LG. */
function PopoverContent({
  className,
  align = "center",
  alignOffset = 0,
  side = "bottom",
  sideOffset = 8,
  ...props
}: PopoverPrimitive.Popup.Props &
  Pick<PopoverPrimitive.Positioner.Props, "align" | "alignOffset" | "side" | "sideOffset">) {
  return (
    <PopoverPrimitive.Portal>
      <PopoverPrimitive.Positioner
        align={align}
        alignOffset={alignOffset}
        side={side}
        sideOffset={sideOffset}
        className="isolate z-50"
      >
        <PopoverPrimitive.Popup
          data-slot="popover-content"
          className={cn(
            "z-50 flex w-75 origin-(--transform-origin) flex-col gap-3 rounded-lg border border-border bg-popover p-4 text-popover-foreground shadow-lg outline-hidden transition-[opacity,scale] duration-150 ease-enter data-ending-style:scale-95 data-ending-style:opacity-0 data-starting-style:scale-95 data-starting-style:opacity-0 motion-reduce:data-ending-style:scale-100 motion-reduce:data-starting-style:scale-100",
            className
          )}
          {...props}
        />
      </PopoverPrimitive.Positioner>
    </PopoverPrimitive.Portal>
  )
}

/** Header row: title at the start, a 16 px close at the end (24 px hit area). */
function PopoverHeader({ className, children, ...props }: React.ComponentProps<"div">) {
  const { t } = useTranslation("ui")

  return (
    <div
      data-slot="popover-header"
      className={cn("flex items-start gap-3", className)}
      {...props}
    >
      <div className="flex min-w-0 flex-1 flex-col gap-1">{children}</div>
      <PopoverPrimitive.Close
        aria-label={t("close")}
        className="relative flex rounded-xs text-icon-tertiary outline-none after:absolute after:-inset-1 hover:text-icon focus-visible:shadow-focus"
      >
        <Icon icon={Cancel01Icon} size="sm" />
      </PopoverPrimitive.Close>
    </div>
  )
}

/** Body/MD/Bold, Text/Primary. */
function PopoverTitle({ className, ...props }: PopoverPrimitive.Title.Props) {
  return (
    <PopoverPrimitive.Title
      data-slot="popover-title"
      className={cn("text-sm font-bold text-foreground", className)}
      {...props}
    />
  )
}

/** Body/SM/Regular, Text/Secondary. */
function PopoverDescription({ className, ...props }: PopoverPrimitive.Description.Props) {
  return (
    <PopoverPrimitive.Description
      data-slot="popover-description"
      className={cn("text-xs text-foreground-secondary", className)}
      {...props}
    />
  )
}

export { Popover, PopoverContent, PopoverDescription, PopoverHeader, PopoverTitle, PopoverTrigger }
