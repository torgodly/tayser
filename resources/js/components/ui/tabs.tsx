import { Tabs as TabsPrimitive } from "@base-ui/react/tabs"
import { cva, type VariantProps } from "class-variance-authority"

import { cn } from "@/lib/utils"

function Tabs({ className, orientation = "horizontal", ...props }: TabsPrimitive.Root.Props) {
  return (
    <TabsPrimitive.Root
      data-slot="tabs"
      data-orientation={orientation}
      className={cn("group/tabs flex flex-col gap-4", className)}
      {...props}
    />
  )
}

/** The list scrolls inside itself when its tabs are wider than the screen (reflow at 320 px), with snap points per tab. */
const tabsListVariants = cva(
  "group/tabs-list flex max-w-full snap-x items-center overflow-x-auto [scrollbar-width:thin]",
  {
  variants: {
    variant: {
      underline: "gap-6 border-b border-border px-[3px] pt-[3px]",
      pill: "w-fit gap-1 rounded-[10px] bg-subtle p-1",
    },
    size: {
      default: "",
      sm: "",
    },
  },
  compoundVariants: [
    { variant: "pill", size: "default", className: "h-11" },
    { variant: "pill", size: "sm", className: "h-10" },
  ],
  defaultVariants: { variant: "underline", size: "default" },
  }
)

/** The Figma Tabs: Underline (page sections, 2 px brand indicator) or Pill (views of the same data); md or sm. */
function TabsList({
  className,
  variant = "underline",
  size = "default",
  ...props
}: TabsPrimitive.List.Props & VariantProps<typeof tabsListVariants>) {
  return (
    <TabsPrimitive.List
      data-slot="tabs-list"
      data-variant={variant}
      data-size={size}
      className={cn(tabsListVariants({ variant, size }), className)}
      {...props}
    />
  )
}

/** A Tab Item: Inactive Text/Tertiary, Hover Text/Primary (+ Border/Strong underline, or Background/Hover pill), Active Text/Brand (underline) or a raised surface (pill). */
function TabsTrigger({ className, ...props }: TabsPrimitive.Tab.Props) {
  return (
    <TabsPrimitive.Tab
      data-slot="tabs-trigger"
      className={cn(
        "group/tab inline-flex shrink-0 snap-start items-center justify-center gap-1.5 text-sm font-medium whitespace-nowrap text-muted-foreground transition-colors duration-150 ease-standard outline-none hover:text-foreground focus-visible:shadow-focus disabled:pointer-events-none disabled:text-disabled-foreground [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4",
        "group-data-[variant=underline]/tabs-list:-mb-px group-data-[variant=underline]/tabs-list:border-b-2 group-data-[variant=underline]/tabs-list:border-transparent group-data-[variant=underline]/tabs-list:px-1 group-data-[variant=underline]/tabs-list:not-data-active:hover:border-border-strong group-data-[variant=underline]/tabs-list:data-active:border-border-brand group-data-[variant=underline]/tabs-list:data-active:text-brand-subtle-foreground",
        "group-data-[variant=underline]/tabs-list:group-data-[size=default]/tabs-list:h-11 group-data-[variant=underline]/tabs-list:group-data-[size=sm]/tabs-list:h-9",
        "group-data-[variant=pill]/tabs-list:h-full group-data-[variant=pill]/tabs-list:rounded-md group-data-[variant=pill]/tabs-list:px-3 group-data-[variant=pill]/tabs-list:not-data-active:hover:bg-hover group-data-[variant=pill]/tabs-list:data-active:border group-data-[variant=pill]/tabs-list:data-active:border-border group-data-[variant=pill]/tabs-list:data-active:bg-surface group-data-[variant=pill]/tabs-list:data-active:text-foreground group-data-[variant=pill]/tabs-list:data-active:shadow-xs",
        className
      )}
      {...props}
    />
  )
}

/** The count pill inside a tab: Background/Muted + Text/Tertiary, Brand-Muted + Text/Brand when active. */
function TabsCount({ className, ...props }: React.ComponentProps<"span">) {
  return (
    <span
      data-slot="tabs-count"
      className={cn(
        "rounded-full bg-muted px-1.5 text-xs font-medium text-muted-foreground group-data-active/tab:bg-brand-muted group-data-active/tab:text-brand-subtle-foreground",
        className
      )}
      {...props}
    />
  )
}

function TabsContent({ className, ...props }: TabsPrimitive.Panel.Props) {
  return (
    <TabsPrimitive.Panel
      data-slot="tabs-content"
      className={cn("flex-1 outline-none", className)}
      {...props}
    />
  )
}

export { Tabs, TabsList, TabsTrigger, TabsCount, TabsContent, tabsListVariants }
