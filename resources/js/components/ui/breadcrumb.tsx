import * as React from "react"
import { mergeProps } from "@base-ui/react/merge-props"
import { useRender } from "@base-ui/react/use-render"
import { ArrowRight01Icon } from "@hugeicons/core-free-icons"
import { useTranslation } from "react-i18next"

import { Icon } from "@/components/ui/icon"
import { cn } from "@/lib/utils"

/** The Figma Breadcrumbs (2–4 levels): gap 6, a 12 px arrow separator that points left in RTL. */
function Breadcrumb({ className, ...props }: React.ComponentProps<"nav">) {
  const { t } = useTranslation("ui")

  return <nav aria-label={t("breadcrumb")} data-slot="breadcrumb" className={className} {...props} />
}

function BreadcrumbList({ className, ...props }: React.ComponentProps<"ol">) {
  return (
    <ol
      data-slot="breadcrumb-list"
      className={cn("flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground", className)}
      {...props}
    />
  )
}

function BreadcrumbItem({ className, ...props }: React.ComponentProps<"li">) {
  return (
    <li
      data-slot="breadcrumb-item"
      className={cn("inline-flex items-center gap-1.5", className)}
      {...props}
    />
  )
}

/** An ancestor link (Body/SM/Regular, Text/Tertiary); pass `render` for an Inertia Link. */
function BreadcrumbLink({ className, render, ...props }: useRender.ComponentProps<"a">) {
  return useRender({
    defaultTagName: "a",
    props: mergeProps<"a">(
      {
        className: cn(
          "rounded-xs transition-colors outline-none hover:text-foreground focus-visible:shadow-focus",
          className
        ),
      },
      props
    ),
    render,
    state: { slot: "breadcrumb-link" },
  })
}

/** The current page: Body/SM/Medium, Text/Primary. */
function BreadcrumbPage({ className, ...props }: React.ComponentProps<"span">) {
  return (
    <span
      data-slot="breadcrumb-page"
      aria-current="page"
      className={cn("font-medium text-foreground", className)}
      {...props}
    />
  )
}

function BreadcrumbSeparator({ children, className, ...props }: React.ComponentProps<"li">) {
  return (
    <li
      data-slot="breadcrumb-separator"
      role="presentation"
      aria-hidden="true"
      className={cn("flex text-icon-tertiary", className)}
      {...props}
    >
      {children ?? <Icon icon={ArrowRight01Icon} size="xs" />}
    </li>
  )
}

export {
  Breadcrumb,
  BreadcrumbList,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbPage,
  BreadcrumbSeparator,
}
