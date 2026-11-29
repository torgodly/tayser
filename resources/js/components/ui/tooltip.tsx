import * as React from "react"
import { Tooltip as TooltipPrimitive } from "@base-ui/react/tooltip"
import { cva, type VariantProps } from "class-variance-authority"

import { cn } from "@/lib/utils"

function TooltipProvider({ delay = 300, ...props }: TooltipPrimitive.Provider.Props) {
  return <TooltipPrimitive.Provider data-slot="tooltip-provider" delay={delay} {...props} />
}

type TooltipLink = { id: string; open: boolean }

const TooltipLinkContext = React.createContext<TooltipLink | null>(null)

/** Tooltip root; it tracks whether the popup is open so the trigger can point `aria-describedby` at it. */
function Tooltip({ open, onOpenChange, ...props }: TooltipPrimitive.Root.Props) {
  const id = React.useId()
  const [isOpen, setIsOpen] = React.useState(false)

  return (
    <TooltipLinkContext value={{ id, open: open ?? isOpen }}>
      <TooltipPrimitive.Root
        data-slot="tooltip"
        open={open}
        onOpenChange={(nextOpen, details) => {
          setIsOpen(nextOpen)
          onOpenChange?.(nextOpen, details)
        }}
        {...props}
      />
    </TooltipLinkContext>
  )
}

/**
 * The element the tooltip explains. While the tooltip shows, the trigger is described by it (`aria-describedby`);
 * pass `describes={false}` when the tooltip only repeats the trigger's own name (IconButton).
 */
function TooltipTrigger({
  describes = true,
  "aria-describedby": describedBy,
  ...props
}: TooltipPrimitive.Trigger.Props & { describes?: boolean }) {
  const link = React.useContext(TooltipLinkContext)
  const tooltipId = describes && link?.open ? `${link.id}-tooltip` : undefined
  const ids = [describedBy, tooltipId].filter(Boolean).join(" ")

  return (
    <TooltipPrimitive.Trigger
      data-slot="tooltip-trigger"
      aria-describedby={ids === "" ? undefined : ids}
      {...props}
    />
  )
}

const tooltipContentVariants = cva(
  "z-50 flex w-fit max-w-60 origin-(--transform-origin) flex-col gap-0.5 rounded-md bg-tooltip text-xs text-tooltip-foreground shadow-md transition-[opacity,scale] duration-150 ease-enter data-ending-style:scale-95 data-ending-style:opacity-0 data-starting-style:scale-95 data-starting-style:opacity-0 motion-reduce:data-ending-style:scale-100 motion-reduce:data-starting-style:scale-100",
  {
    variants: {
      size: {
        sm: "px-2.5 py-1.5 font-medium",
        md: "px-3 py-2.5 font-bold",
      },
    },
    defaultVariants: { size: "sm" },
  }
)

/** The Figma Tooltip: Tooltip/Bg box, radius 8, Shadow/MD, 12×7 arrow; sm = one Medium 12/18 line (px10 py6, h30), md = bold title + `TooltipBody` (px12 py10). */
function TooltipContent({
  className,
  side = "top",
  sideOffset = 8,
  align = "center",
  alignOffset = 0,
  size,
  children,
  ...props
}: TooltipPrimitive.Popup.Props &
  VariantProps<typeof tooltipContentVariants> &
  Pick<TooltipPrimitive.Positioner.Props, "align" | "alignOffset" | "side" | "sideOffset">) {
  const link = React.useContext(TooltipLinkContext)

  return (
    <TooltipPrimitive.Portal>
      <TooltipPrimitive.Positioner
        align={align}
        alignOffset={alignOffset}
        side={side}
        sideOffset={sideOffset}
        className="isolate z-50"
      >
        <TooltipPrimitive.Popup
          data-slot="tooltip-content"
          id={link ? `${link.id}-tooltip` : undefined}
          className={cn(tooltipContentVariants({ size }), className)}
          {...props}
        >
          {children}
          <TooltipPrimitive.Arrow
            className={cn(
              "flex h-[7px] w-3 text-tooltip",
              "data-[side=top]:top-full data-[side=bottom]:bottom-full data-[side=bottom]:rotate-180",
              "data-[side=left]:left-[calc(100%-2.5px)] data-[side=left]:-rotate-90 data-[side=right]:right-[calc(100%-2.5px)] data-[side=right]:rotate-90",
              "data-[side=inline-start]:inset-s-[calc(100%-2.5px)] data-[side=inline-start]:ltr:-rotate-90 data-[side=inline-start]:rtl:rotate-90",
              "data-[side=inline-end]:inset-e-[calc(100%-2.5px)] data-[side=inline-end]:ltr:rotate-90 data-[side=inline-end]:rtl:-rotate-90"
            )}
          >
            <svg viewBox="0 0 12 7" aria-hidden="true" className="size-full shrink-0 fill-current">
              <path d="M0 0h12L6.8 6.3a1 1 0 0 1-1.6 0z" />
            </svg>
          </TooltipPrimitive.Arrow>
        </TooltipPrimitive.Popup>
      </TooltipPrimitive.Positioner>
    </TooltipPrimitive.Portal>
  )
}

/** The md tooltip body line: Body/SM/Regular at 80 % opacity under the bold title. */
function TooltipBody({ className, ...props }: React.ComponentProps<"span">) {
  return (
    <span
      data-slot="tooltip-body"
      className={cn("font-normal opacity-80", className)}
      {...props}
    />
  )
}

export { Tooltip, TooltipTrigger, TooltipContent, TooltipBody, TooltipProvider }
