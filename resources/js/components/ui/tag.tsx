import { Toggle as TogglePrimitive } from "@base-ui/react/toggle"
import { Cancel01Icon } from "@hugeicons/core-free-icons"
import { cva, type VariantProps } from "class-variance-authority"
import { useTranslation } from "react-i18next"

import { Icon } from "@/components/ui/icon"
import { cn } from "@/lib/utils"

const tagVariants = cva(
  "inline-flex shrink-0 items-center justify-center gap-1.5 rounded-full bg-chip font-medium whitespace-nowrap text-foreground transition-[color,background-color,box-shadow] duration-150 ease-standard outline-none hover:bg-chip-hover focus-visible:shadow-focus data-pressed:inset-ring-[1.5px] data-pressed:inset-ring-chip-selected-border data-pressed:bg-chip-selected data-pressed:text-chip-selected-foreground disabled:pointer-events-none disabled:bg-disabled disabled:text-disabled-foreground [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4",
  {
    variants: {
      size: {
        sm: "h-7 px-2.5 text-xs",
        default: "h-8 px-3 text-sm",
        lg: "h-9 px-3.5 text-sm",
      },
    },
    defaultVariants: { size: "default" },
  }
)

/** The Figma Tag as a selectable filter chip: pressed = Chip/Selected (1.5 px brand stroke as an inset ring, tint and text). */
function Tag({
  className,
  size,
  ...props
}: TogglePrimitive.Props & VariantProps<typeof tagVariants>) {
  return (
    <TogglePrimitive
      data-slot="tag"
      className={cn(tagVariants({ size }), className)}
      {...props}
    />
  )
}

/**
 * The Figma Tag with Removable on: a label plus a 14 px cancel-01 button (24 px hit area) at the end.
 * The button is named after the item ("إزالة الرياض"); pass `name` when the children are not plain text.
 */
function RemovableTag({
  className,
  size,
  children,
  name,
  onRemove,
  ...props
}: React.ComponentProps<"span"> &
  VariantProps<typeof tagVariants> & { name?: string; onRemove: () => void }) {
  const { t } = useTranslation("ui")
  const itemName = name ?? (typeof children === "string" ? children : undefined)

  return (
    <span
      data-slot="tag"
      className={cn(tagVariants({ size }), "hover:bg-chip", className)}
      {...props}
    >
      {children}
      <button
        type="button"
        aria-label={itemName === undefined ? t("remove") : t("remove_item", { name: itemName })}
        onClick={onRemove}
        className="relative flex rounded-full text-icon-secondary outline-none after:absolute after:-inset-[5px] hover:text-icon focus-visible:shadow-focus"
      >
        <Icon icon={Cancel01Icon} size={14} />
      </button>
    </span>
  )
}

export { RemovableTag, Tag, tagVariants }
