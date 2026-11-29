import * as React from "react"
import { mergeProps } from "@base-ui/react/merge-props"
import { useRender } from "@base-ui/react/use-render"
import { ArrowLeft02Icon, ArrowRight02Icon } from "@hugeicons/core-free-icons"
import { useTranslation } from "react-i18next"

import { buttonVariants } from "@/components/ui/button"
import { Icon } from "@/components/ui/icon"
import { cn } from "@/lib/utils"

/**
 * The Figma Pagination (Numbers / Simple): page numbers between outline Previous / Next buttons.
 * Below the sm breakpoint the steps become icon-only and the row wraps, so it reflows at 320 px.
 */
function Pagination({ className, ...props }: React.ComponentProps<"nav">) {
  const { t } = useTranslation("ui")

  return (
    <nav
      aria-label={t("pagination.label")}
      data-slot="pagination"
      className={cn("flex max-w-full flex-wrap items-center gap-y-2", className)}
      {...props}
    />
  )
}

function PaginationContent({ className, ...props }: React.ComponentProps<"ul">) {
  return (
    <ul
      data-slot="pagination-content"
      className={cn("flex flex-wrap items-center gap-1", className)}
      {...props}
    />
  )
}

function PaginationItem({ ...props }: React.ComponentProps<"li">) {
  return <li data-slot="pagination-item" {...props} />
}

type PaginationLinkProps = useRender.ComponentProps<"a"> & {
  isActive?: boolean
  /** The page number as shown; names the link «صفحة N» so it is not read as a bare number. */
  page?: string
}

/** .Page Number: 36×36, radius 8, Body/MD/Medium Text/Secondary; Current = Brand-Subtle, 1 px Border/Brand, Text/Brand. Pass `render` for an Inertia Link. */
function PaginationLink({ className, isActive = false, page, render, ...props }: PaginationLinkProps) {
  const { t } = useTranslation("ui")

  return useRender({
    defaultTagName: "a",
    props: mergeProps<"a">(
      {
        "aria-current": isActive ? "page" : undefined,
        "aria-label": page === undefined ? undefined : t("pagination.page", { page }),
        className: cn(
          "inline-flex size-9 items-center justify-center rounded-md border border-transparent text-sm font-medium text-foreground-secondary transition-colors duration-150 ease-standard outline-none hover:bg-hover focus-visible:shadow-focus aria-[current=page]:border-border-brand aria-[current=page]:bg-brand-subtle aria-[current=page]:text-brand-subtle-foreground",
          className
        ),
      },
      props
    ),
    render,
    state: { slot: "pagination-link", active: isActive },
  })
}

function PaginationStep({
  className,
  direction,
  render,
  children,
  ...props
}: useRender.ComponentProps<"a"> & { direction: "previous" | "next" }) {
  const { t } = useTranslation("ui")
  const icon = <Icon icon={direction === "previous" ? ArrowLeft02Icon : ArrowRight02Icon} size="sm" />

  return useRender({
    defaultTagName: "a",
    props: mergeProps<"a">(
      {
        className: cn(
          buttonVariants({ variant: "outline" }),
          "aria-disabled:pointer-events-none aria-disabled:border-transparent aria-disabled:bg-disabled aria-disabled:text-disabled-foreground aria-disabled:shadow-none aria-disabled:[&_svg]:text-icon-disabled max-sm:size-9 max-sm:px-0",
          className
        ),
        children: (
          <>
            {direction === "previous" && icon}
            <span className="max-sm:sr-only">{children ?? t(`pagination.${direction}`)}</span>
            {direction === "next" && icon}
          </>
        ),
      },
      props
    ),
    render,
  })
}

/** Outline md "Previous" with arrow-left-02 at the start (mirrored in RTL). */
function PaginationPrevious({ className, ...props }: useRender.ComponentProps<"a">) {
  return <PaginationStep direction="previous" className={cn("me-2", className)} {...props} />
}

/** Outline md "Next" with arrow-right-02 at the end (mirrored in RTL). */
function PaginationNext({ className, ...props }: useRender.ComponentProps<"a">) {
  return <PaginationStep direction="next" className={cn("ms-2", className)} {...props} />
}

function PaginationEllipsis({ className, ...props }: React.ComponentProps<"span">) {
  const { t } = useTranslation("ui")

  return (
    <span
      data-slot="pagination-ellipsis"
      className={cn("flex size-9 items-center justify-center text-sm font-medium text-foreground-secondary", className)}
      {...props}
    >
      <span aria-hidden="true">…</span>
      <span className="sr-only">{t("pagination.more")}</span>
    </span>
  )
}

/** The result count at the far end: Body/SM/Regular, Text/Tertiary. */
function PaginationSummary({ className, ...props }: React.ComponentProps<"p">) {
  return (
    <p
      data-slot="pagination-summary"
      className={cn("text-xs text-muted-foreground", className)}
      {...props}
    />
  )
}

export {
  Pagination,
  PaginationContent,
  PaginationEllipsis,
  PaginationItem,
  PaginationLink,
  PaginationNext,
  PaginationPrevious,
  PaginationSummary,
}
