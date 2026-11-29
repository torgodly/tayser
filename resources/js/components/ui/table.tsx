import * as React from "react"

import { cn } from "@/lib/utils"

/** The Figma table frame: horizontal scroll container around a full-width table. */
function Table({ className, ...props }: React.ComponentProps<"table">) {
  return (
    <div data-slot="table-container" className="relative w-full overflow-x-auto">
      <table
        data-slot="table"
        className={cn("w-full caption-bottom border-collapse text-sm", className)}
        {...props}
      />
    </div>
  )
}

function TableHeader({ className, ...props }: React.ComponentProps<"thead">) {
  return (
    <thead
      data-slot="table-header"
      className={cn("bg-table-header", className)}
      {...props}
    />
  )
}

function TableBody({ className, ...props }: React.ComponentProps<"tbody">) {
  return <tbody data-slot="table-body" className={cn(className)} {...props} />
}

function TableFooter({ className, ...props }: React.ComponentProps<"tfoot">) {
  return (
    <tfoot
      data-slot="table-footer"
      className={cn("border-t border-border font-medium", className)}
      {...props}
    />
  )
}

/** A row: Surface with a Border/Subtle divider; Hover = Table/Row-Hover, Selected (data-state=selected) = Table/Row-Selected. */
function TableRow({ className, ...props }: React.ComponentProps<"tr">) {
  return (
    <tr
      data-slot="table-row"
      className={cn(
        "border-b border-border-subtle transition-colors duration-150 ease-standard [tbody_&]:bg-surface [tbody_&]:hover:bg-table-row-hover data-[state=selected]:bg-table-row-selected [tbody_&]:data-[state=selected]:hover:bg-table-row-selected [thead_&]:border-border",
        className
      )}
      {...props}
    />
  )
}

/** Table Header Cell: h44, px16, Body/SM/Medium Text/Primary on Table/Header-Bg. */
function TableHead({ className, ...props }: React.ComponentProps<"th">) {
  return (
    <th
      data-slot="table-head"
      className={cn(
        "h-11 px-4 text-start align-middle text-xs font-medium whitespace-nowrap text-foreground [&:has([role=checkbox])]:w-12 [&:has([role=checkbox])]:px-0 [&:has([role=checkbox])]:text-center",
        className
      )}
      {...props}
    />
  )
}

/** Table Cell: h60, px16, Body/MD/Regular Text/Primary. */
function TableCell({ className, ...props }: React.ComponentProps<"td">) {
  return (
    <td
      data-slot="table-cell"
      className={cn(
        "h-15 px-4 align-middle text-sm whitespace-nowrap text-foreground [&:has([role=checkbox])]:w-12 [&:has([role=checkbox])]:px-0 [&:has([role=checkbox])]:text-center",
        className
      )}
      {...props}
    />
  )
}

function TableCaption({ className, ...props }: React.ComponentProps<"caption">) {
  return (
    <caption
      data-slot="table-caption"
      className={cn("mt-4 text-xs text-muted-foreground", className)}
      {...props}
    />
  )
}

export {
  Table,
  TableHeader,
  TableBody,
  TableFooter,
  TableHead,
  TableRow,
  TableCell,
  TableCaption,
}
