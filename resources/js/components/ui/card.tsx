import * as React from "react"
import { cva, type VariantProps } from "class-variance-authority"

import { cn } from "@/lib/utils"

const cardVariants = cva(
  "group/card flex flex-col gap-3 rounded-lg border border-border bg-card p-5 text-card-foreground",
  {
    variants: {
      state: {
        default: "",
        interactive:
          "cursor-pointer shadow-sm transition-[box-shadow,translate] duration-150 ease-standard hover:-translate-y-px hover:shadow-md focus-visible:shadow-focus motion-reduce:hover:translate-y-0",
        selected: "border-border-brand bg-brand-subtle inset-ring-[0.5px] inset-ring-border-brand",
      },
    },
    defaultVariants: { state: "default" },
  }
)

/** The Figma Card: 1 px Border/Default, radius 12, padding 20, gap 12; Interactive (Shadow/SM, hover lift) or Selected (1.5 px brand stroke: 1 px border + 0.5 px inset ring, since Chromium floors 1.5 px borders). */
function Card({
  className,
  state,
  ...props
}: React.ComponentProps<"div"> & VariantProps<typeof cardVariants>) {
  return (
    <div
      data-slot="card"
      data-state={state ?? "default"}
      className={cn(cardVariants({ state }), className)}
      {...props}
    />
  )
}

/** Card Header · Shell: title (+ subtitle) at the start, trailing link, badge or action at the end. */
function CardHeader({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="card-header"
      className={cn("flex items-start gap-3", className)}
      {...props}
    />
  )
}

function CardHeading({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="card-heading"
      className={cn("flex min-w-0 flex-1 flex-col gap-0.75", className)}
      {...props}
    />
  )
}

/** Heading/XS (16/26 bold), Text/Primary. */
function CardTitle({ className, ...props }: React.ComponentProps<"h3">) {
  return (
    <h3
      data-slot="card-title"
      className={cn("text-base font-bold text-foreground", className)}
      {...props}
    />
  )
}

/** Body/SM/Regular, Text/Tertiary. */
function CardDescription({ className, ...props }: React.ComponentProps<"p">) {
  return (
    <p
      data-slot="card-description"
      className={cn("text-xs text-muted-foreground", className)}
      {...props}
    />
  )
}

function CardAction({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="card-action"
      className={cn("flex shrink-0 items-center gap-2", className)}
      {...props}
    />
  )
}

function CardContent({ className, ...props }: React.ComponentProps<"div">) {
  return <div data-slot="card-content" className={cn(className)} {...props} />
}

function CardFooter({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="card-footer"
      className={cn("flex items-center gap-3", className)}
      {...props}
    />
  )
}

export {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardHeading,
  CardTitle,
  cardVariants,
}
