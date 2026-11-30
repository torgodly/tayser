import { cva, type VariantProps } from "class-variance-authority"

import { cn } from "@/lib/utils"

const emptyVariants = cva(
  "group/empty mx-auto flex w-full min-w-0 flex-col items-center justify-center text-center text-balance",
  {
    variants: {
      size: {
        section: "max-w-80 gap-3 py-6",
        page: "max-w-100 gap-4 py-10",
      },
    },
    defaultVariants: { size: "section" },
  }
)

/** The Figma Empty State: centered icon, title, description and an optional action; Section (320) or Page (400), centred in its container. */
function Empty({
  className,
  size = "section",
  ...props
}: React.ComponentProps<"div"> & VariantProps<typeof emptyVariants>) {
  return (
    <div
      data-slot="empty"
      data-size={size}
      className={cn(emptyVariants({ size }), className)}
      {...props}
    />
  )
}

const emptyMediaVariants = cva(
  "flex shrink-0 items-center justify-center rounded-full group-data-[size=page]/empty:size-16 group-data-[size=page]/empty:[&_svg]:size-8 group-data-[size=section]/empty:size-12 group-data-[size=section]/empty:[&_svg]:size-6",
  {
    variants: {
      tone: {
        brand: "bg-brand-subtle text-icon-brand",
        danger: "bg-destructive-subtle text-icon-destructive",
        neutral: "bg-muted text-icon-secondary",
      },
    },
    defaultVariants: { tone: "brand" },
  }
)

/** The circular icon wrap: 48 (section) or 64 (page) with a 24 / 32 px icon. */
function EmptyMedia({
  className,
  tone,
  ...props
}: React.ComponentProps<"div"> & VariantProps<typeof emptyMediaVariants>) {
  return (
    <div
      data-slot="empty-media"
      className={cn(emptyMediaVariants({ tone }), className)}
      {...props}
    />
  )
}

/** Body/LG/Bold (section) or Heading/SM (page), Text/Primary. */
function EmptyTitle({ className, ...props }: React.ComponentProps<"h3">) {
  return (
    <h3
      data-slot="empty-title"
      className={cn(
        "font-bold text-foreground group-data-[size=page]/empty:text-lg group-data-[size=section]/empty:text-base",
        className
      )}
      {...props}
    />
  )
}

/** Body/MD/Regular, Text/Secondary. */
function EmptyDescription({ className, ...props }: React.ComponentProps<"p">) {
  return (
    <p
      data-slot="empty-description"
      className={cn("text-sm text-foreground-secondary", className)}
      {...props}
    />
  )
}

/** The action row; the Figma Empty State draws its outline action without Shadow/XS, so buttons here drop it. */
function EmptyContent({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="empty-content"
      className={cn("flex items-center justify-center gap-2 *:data-[slot=button]:not-focus-visible:shadow-none", className)}
      {...props}
    />
  )
}

export { Empty, EmptyMedia, EmptyTitle, EmptyDescription, EmptyContent }
