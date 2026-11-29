import { mergeProps } from "@base-ui/react/merge-props"
import { useRender } from "@base-ui/react/use-render"
import { cva, type VariantProps } from "class-variance-authority"

import { cn } from "@/lib/utils"

const badgeVariants = cva(
  "group/badge inline-flex w-fit shrink-0 items-center justify-center gap-1 overflow-hidden rounded-full font-medium whitespace-nowrap [&>svg]:pointer-events-none [&>svg]:shrink-0 [&>svg]:text-(--badge-icon)",
  {
    variants: {
      variant: {
        subtle: "",
        outline: "border bg-surface",
        solid: "",
      },
      tone: {
        neutral: "",
        success: "",
        warning: "",
        danger: "",
        info: "",
      },
      size: {
        default: "px-2 py-0.5 text-xs [&>svg]:size-3.5",
        sm: "px-1.5 py-px text-2xs [&>svg]:size-3",
      },
    },
    compoundVariants: [
      { variant: ["subtle", "outline"], tone: "neutral", className: "text-foreground-secondary [--badge-icon:var(--icon-secondary)]" },
      { variant: ["subtle", "outline"], tone: "success", className: "text-success-subtle-foreground [--badge-icon:var(--icon-success)]" },
      { variant: ["subtle", "outline"], tone: "warning", className: "text-warning-subtle-foreground [--badge-icon:var(--icon-warning)]" },
      { variant: ["subtle", "outline"], tone: "danger", className: "text-destructive-subtle-foreground [--badge-icon:var(--icon-destructive)]" },
      { variant: ["subtle", "outline"], tone: "info", className: "text-info-subtle-foreground [--badge-icon:var(--icon-info)]" },
      { variant: "subtle", tone: "neutral", className: "bg-muted" },
      { variant: "subtle", tone: "success", className: "bg-success-subtle" },
      { variant: "subtle", tone: "warning", className: "bg-warning-subtle" },
      { variant: "subtle", tone: "danger", className: "bg-destructive-subtle" },
      { variant: "subtle", tone: "info", className: "bg-info-subtle" },
      { variant: "outline", tone: "neutral", className: "border-border" },
      { variant: "outline", tone: "success", className: "border-border-success" },
      { variant: "outline", tone: "warning", className: "border-border-warning" },
      { variant: "outline", tone: "danger", className: "border-border-destructive-subtle" },
      { variant: "outline", tone: "info", className: "border-border-info" },
      { variant: "solid", className: "[--badge-icon:currentColor]" },
      { variant: "solid", tone: "neutral", className: "bg-inverse text-inverse-foreground" },
      { variant: "solid", tone: "success", className: "bg-success text-success-foreground" },
      { variant: "solid", tone: "warning", className: "bg-warning text-warning-foreground" },
      { variant: "solid", tone: "danger", className: "bg-destructive text-destructive-foreground" },
      { variant: "solid", tone: "info", className: "bg-info text-info-foreground" },
    ],
    defaultVariants: { variant: "subtle", tone: "neutral", size: "default" },
  }
)

/** The Figma Badge: Neutral/Success/Warning/Danger/Info × Subtle/Outline/Solid × md/sm, with an optional dot or icon child. */
function Badge({
  className,
  variant,
  tone,
  size,
  render,
  ...props
}: useRender.ComponentProps<"span"> & VariantProps<typeof badgeVariants>) {
  return useRender({
    defaultTagName: "span",
    props: mergeProps<"span">(
      { className: cn(badgeVariants({ variant, tone, size }), className) },
      props
    ),
    render,
    state: { slot: "badge", variant, tone },
  })
}

/** The 6 px status dot inside a Badge (Add-on = Dot); takes the badge's icon color. */
function BadgeDot({ className, ...props }: React.ComponentProps<"span">) {
  return (
    <span
      aria-hidden="true"
      data-slot="badge-dot"
      className={cn(
        "size-1.5 shrink-0 rounded-full bg-(--badge-icon)",
        className
      )}
      {...props}
    />
  )
}

const countBadgeVariants = cva(
  "inline-flex shrink-0 items-center justify-center rounded-full border-2 border-surface font-bold text-primary-foreground",
  {
    variants: {
      tone: {
        brand: "bg-primary",
        danger: "bg-destructive text-destructive-foreground",
      },
      type: {
        count: "h-5 min-w-5.5 px-[5px] text-2xs",
        dot: "size-3",
      },
    },
    defaultVariants: { tone: "danger", type: "count" },
  }
)

/** The Figma Count Badge: an 8 px dot or an h16 count pill (px5), Danger or Brand, inside a 2 px Background/Surface ring (outer 12 / h20). */
function CountBadge({
  className,
  tone,
  type,
  ...props
}: React.ComponentProps<"span"> & VariantProps<typeof countBadgeVariants>) {
  return (
    <span
      data-slot="count-badge"
      className={cn(countBadgeVariants({ tone, type }), className)}
      {...props}
    />
  )
}

export { Badge, BadgeDot, CountBadge, badgeVariants, countBadgeVariants }
