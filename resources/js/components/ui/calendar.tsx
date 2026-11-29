import * as React from "react"
import {
  ArrowDown01Icon,
  ArrowLeft01Icon,
  ArrowRight01Icon,
  ArrowUp01Icon,
} from "@hugeicons/core-free-icons"
import { DayPicker, getDefaultClassNames } from "react-day-picker"
import { ar, enUS } from "react-day-picker/locale"
import { useTranslation } from "react-i18next"

import { buttonVariants } from "@/components/ui/button"
import { useDirection } from "@/components/ui/direction"
import { Icon } from "@/components/ui/icon"
import { cn } from "@/lib/utils"

const chevrons = {
  left: ArrowLeft01Icon,
  right: ArrowRight01Icon,
  up: ArrowUp01Icon,
  down: ArrowDown01Icon,
} as const

/**
 * The Figma Calendar (.Day 40×40, radius 8): week starts Saturday, Western digits, Arabic month names, RTL-aware navigation.
 * react-day-picker already swaps the chevrons in RTL, so the 18 px icons are not mirrored a second time.
 */
function Calendar({
  className,
  classNames,
  showOutsideDays = true,
  formatters,
  components,
  ...props
}: React.ComponentProps<typeof DayPicker>) {
  const { t, i18n } = useTranslation("ui")
  const direction = useDirection()
  const defaults = getDefaultClassNames()
  const dayButton = "relative flex size-10 items-center justify-center rounded-md text-sm text-foreground outline-none transition-colors duration-150 ease-standard hover:bg-hover focus-visible:shadow-focus"

  return (
    <DayPicker
      dir={direction}
      locale={i18n.language === "ar" ? ar : enUS}
      weekStartsOn={6}
      numerals="latn"
      navLayout="around"
      showOutsideDays={showOutsideDays}
      className={cn("w-fit", className)}
      formatters={{
        formatWeekdayName: (date) => t(`calendar.weekdays.${date.getDay()}`),
        ...formatters,
      }}
      classNames={{
        root: cn("w-fit", defaults.root),
        months: "relative flex flex-col gap-4",
        month: "grid grid-cols-[auto_1fr_auto] items-center gap-y-2",
        month_caption: "col-start-2 row-start-1 flex h-8 items-center justify-center",
        caption_label: "text-base font-bold text-foreground",
        button_previous: cn(buttonVariants({ variant: "ghost", size: "icon-sm" }), "col-start-1 row-start-1 text-icon-secondary [&_svg]:size-4.5"),
        button_next: cn(buttonVariants({ variant: "ghost", size: "icon-sm" }), "col-start-3 row-start-1 text-icon-secondary [&_svg]:size-4.5"),
        month_grid: "col-span-3 border-separate border-spacing-1",
        weekdays: "",
        weekday: "h-6 w-10 text-xs font-medium text-muted-foreground",
        week: "",
        day: "p-0 text-center",
        day_button: dayButton,
        today: "[&>button]:border [&>button]:border-border-brand [&>button]:font-bold [&>button]:text-brand-subtle-foreground",
        selected: "[&>button]:bg-primary [&>button]:font-bold [&>button]:text-primary-foreground [&>button]:hover:bg-primary-hover",
        range_start: "",
        range_end: "",
        range_middle: "[&>button]:rounded-none [&>button]:bg-brand-subtle! [&>button]:font-normal! [&>button]:text-brand-subtle-foreground! [&>button]:hover:bg-brand-muted!",
        outside: "[&>button]:text-disabled-foreground",
        disabled: "[&>button]:pointer-events-none [&>button]:text-disabled-foreground",
        hidden: "invisible",
        ...classNames,
      }}
      components={{
        Chevron: ({ className: chevronClass, orientation = "left" }) => (
          <Icon icon={chevrons[orientation]} size={18} mirror={false} className={chevronClass} />
        ),
        ...components,
      }}
      {...props}
    />
  )
}

/** The Calendar footer (337:121): pt 8, the Primary sm "تطبيق" then the Ghost sm "مسح", at the inline start. */
function CalendarFooter({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="calendar-footer"
      className={cn("flex items-center gap-2 pt-2", className)}
      {...props}
    />
  )
}

export { Calendar, CalendarFooter }
