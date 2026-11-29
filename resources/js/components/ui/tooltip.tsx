import { Tooltip as TooltipPrimitive } from "@base-ui/react/tooltip"

import { cn } from "@/lib/utils"

function TooltipProvider({ delay = 300, ...props }: TooltipPrimitive.Provider.Props) {
  return <TooltipPrimitive.Provider data-slot="tooltip-provider" delay={delay} {...props} />
}

function Tooltip({ ...props }: TooltipPrimitive.Root.Props) {
  return <TooltipPrimitive.Root data-slot="tooltip" {...props} />
}

function TooltipTrigger({ ...props }: TooltipPrimitive.Trigger.Props) {
  return <TooltipPrimitive.Trigger data-slot="tooltip-trigger" {...props} />
}

/** The Figma Tooltip: Tooltip/Bg box, px 12, py 10, radius 8, Shadow/MD, 12×7 arrow; sm = one bold line, md = title + body. */
function TooltipContent({
  className,
  side = "top",
  sideOffset = 8,
  align = "center",
  alignOffset = 0,
  children,
  ...props
}: TooltipPrimitive.Popup.Props &
  Pick<TooltipPrimitive.Positioner.Props, "align" | "alignOffset" | "side" | "sideOffset">) {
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
          className={cn(
            "z-50 flex w-fit max-w-60 origin-(--transform-origin) flex-col gap-0.5 rounded-md bg-tooltip px-3 py-2.5 text-xs font-bold text-tooltip-foreground shadow-md transition-[opacity,scale] duration-150 ease-enter data-ending-style:scale-95 data-ending-style:opacity-0 data-starting-style:scale-95 data-starting-style:opacity-0",
            className
          )}
          {...props}
        >
          {children}
          <TooltipPrimitive.Arrow
            className={cn(
              "flex h-[7px] w-3 text-tooltip",
              "data-[side=top]:top-full data-[side=bottom]:bottom-full data-[side=bottom]:rotate-180",
              "data-[side=left]:left-[calc(100%-2.5px)] data-[side=left]:-rotate-90 data-[side=right]:right-[calc(100%-2.5px)] data-[side=right]:rotate-90"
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
