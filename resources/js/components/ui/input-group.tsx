import * as React from "react"
import { Input as InputPrimitive } from "@base-ui/react/input"
import { cva, type VariantProps } from "class-variance-authority"

import { Button } from "@/components/ui/button"
import { useFieldRequired } from "@/components/ui/field"
import { cn } from "@/lib/utils"

const inputGroupVariants = cva(
  "group/input-group relative flex w-full min-w-0 items-center gap-2 rounded-md border border-input bg-field text-foreground shadow-xs transition-[border-color,box-shadow] duration-150 ease-standard hover:border-input-hover has-[[data-slot=input-group-control]:focus-visible]:border-ring has-[[data-slot=input-group-control]:focus-visible:not([aria-invalid=true])]:shadow-focus has-[[data-slot=input-group-control][aria-invalid=true]:focus-visible]:shadow-focus-danger has-[[data-slot=input-group-control]:disabled]:pointer-events-none has-[[data-slot=input-group-control]:disabled]:bg-field-disabled has-[[data-slot=input-group-control]:disabled]:shadow-none has-[[data-slot=input-group-control]:disabled]:text-disabled-foreground has-[[data-slot=input-group-control][aria-invalid=true]]:border-border-destructive has-[>textarea]:h-auto",
  {
    variants: {
      size: {
        default: "h-9 px-2.5 text-sm [&_svg:not([class*='size-'])]:size-4",
        lg: "h-11 px-3 text-base [&_svg:not([class*='size-'])]:size-5",
      },
    },
    defaultVariants: { size: "default" },
  }
)

/** An Input with add-ons (Figma Input Add-on Search/Currency/Phone/Password): icon, prefix, suffix, divider, kbd or button around one control. */
function InputGroup({
  className,
  size,
  ...props
}: React.ComponentProps<"div"> & VariantProps<typeof inputGroupVariants>) {
  return (
    <div
      data-slot="input-group"
      data-size={size ?? "default"}
      role="group"
      className={cn(inputGroupVariants({ size }), className)}
      {...props}
    />
  )
}

const inputGroupAddonVariants = cva(
  "flex shrink-0 cursor-text items-center gap-2 text-icon-secondary select-none group-has-[[data-slot=input-group-control]:disabled]/input-group:text-icon-disabled",
  {
    variants: {
      align: {
        "inline-start": "order-first",
        "inline-end": "order-last",
      },
    },
    defaultVariants: { align: "inline-start" },
  }
)

/** A slot at the start or end of the group; clicking it focuses the control. */
function InputGroupAddon({
  className,
  align = "inline-start",
  ...props
}: React.ComponentProps<"div"> & VariantProps<typeof inputGroupAddonVariants>) {
  return (
    <div
      data-slot="input-group-addon"
      data-align={align}
      className={cn(inputGroupAddonVariants({ align }), className)}
      onClick={(event) => {
        if ((event.target as HTMLElement).closest("button")) {
          return
        }
        event.currentTarget.parentElement
          ?.querySelector<HTMLInputElement>("[data-slot=input-group-control]")
          ?.focus()
      }}
      {...props}
    />
  )
}

/** A compact ghost button inside the group (password eye, country code picker). */
function InputGroupButton({
  className,
  type = "button",
  variant = "ghost",
  ...props
}: Omit<React.ComponentProps<typeof Button>, "type"> & {
  type?: "button" | "submit" | "reset"
}) {
  return (
    <Button
      type={type}
      variant={variant}
      size="icon-sm"
      className={cn("-mx-1.5 size-7 text-icon-secondary", className)}
      {...props}
    />
  )
}

/** Plain add-on text (the "د.ل" suffix): Body/MD/Regular, Text/Tertiary; the phone "+218" prefix adds `font-medium gap-2`. */
function InputGroupText({ className, ...props }: React.ComponentProps<"span">) {
  return (
    <span
      className={cn(
        "flex items-center gap-1 text-muted-foreground [&_svg]:pointer-events-none",
        className
      )}
      {...props}
    />
  )
}

/** The 1 × 20 px divider between an add-on and the value (Border/Default). */
function InputGroupSeparator({ className, ...props }: React.ComponentProps<"span">) {
  return (
    <span
      aria-hidden="true"
      className={cn("h-5 w-px shrink-0 bg-border", className)}
      {...props}
    />
  )
}

/** The group's text control; a Base UI Input, so Field links its label, helper and error to it. */
function InputGroupInput({ className, ...props }: React.ComponentProps<"input">) {
  const required = useFieldRequired()

  return (
    <InputPrimitive
      data-slot="input-group-control"
      aria-required={required || undefined}
      className={cn(
        "h-full min-w-0 flex-1 bg-transparent text-inherit outline-none placeholder:text-placeholder disabled:cursor-not-allowed disabled:placeholder:text-disabled-foreground",
        className
      )}
      {...props}
    />
  )
}

export {
  InputGroup,
  InputGroupAddon,
  InputGroupButton,
  InputGroupText,
  InputGroupSeparator,
  InputGroupInput,
}
