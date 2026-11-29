import { AlertCircleIcon, HelpCircleIcon } from "@hugeicons/core-free-icons"
import { cva, type VariantProps } from "class-variance-authority"

import { Icon } from "@/components/ui/icon"
import { Label } from "@/components/ui/label"
import { Separator } from "@/components/ui/separator"
import { cn } from "@/lib/utils"

function FieldSet({ className, ...props }: React.ComponentProps<"fieldset">) {
  return (
    <fieldset
      data-slot="field-set"
      className={cn(
        "flex flex-col gap-4 has-[>[data-slot=checkbox-group]]:gap-3 has-[>[data-slot=radio-group]]:gap-3",
        className
      )}
      {...props}
    />
  )
}

function FieldLegend({
  className,
  variant = "legend",
  ...props
}: React.ComponentProps<"legend"> & { variant?: "legend" | "label" }) {
  return (
    <legend
      data-slot="field-legend"
      data-variant={variant}
      className={cn(
        "mb-1.5 font-bold text-foreground data-[variant=label]:text-xs data-[variant=label]:font-medium data-[variant=legend]:text-base",
        className
      )}
      {...props}
    />
  )
}

function FieldGroup({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="field-group"
      className={cn(
        "group/field-group @container/field-group flex w-full flex-col gap-5 data-[slot=checkbox-group]:gap-3 *:data-[slot=field-group]:gap-4",
        className
      )}
      {...props}
    />
  )
}

const fieldVariants = cva("group/field flex w-full gap-1.5", {
  variants: {
    orientation: {
      vertical: "flex-col *:w-full [&>.sr-only]:w-auto",
      horizontal:
        "flex-row items-start gap-3 *:data-[slot=field-label]:flex-auto",
    },
  },
  defaultVariants: { orientation: "vertical" },
})

/** One form control with its label, helper and error (Figma Input anatomy: label, field, helper; gap 6). */
function Field({
  className,
  orientation = "vertical",
  ...props
}: React.ComponentProps<"div"> & VariantProps<typeof fieldVariants>) {
  return (
    <div
      role="group"
      data-slot="field"
      data-orientation={orientation}
      className={cn(fieldVariants({ orientation }), className)}
      {...props}
    />
  )
}

function FieldContent({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="field-content"
      className={cn("flex flex-1 flex-col", className)}
      {...props}
    />
  )
}

/** The field label; `required` adds the Text/Danger star and `help` a 14 px help icon. */
function FieldLabel({
  className,
  required = false,
  help = false,
  children,
  ...props
}: React.ComponentProps<typeof Label> & { required?: boolean; help?: boolean }) {
  return (
    <Label
      data-slot="field-label"
      className={cn(
        "w-fit group-has-[[data-size=lg]]/field:text-sm group-data-[orientation=horizontal]/field:text-sm group-data-[orientation=horizontal]/field:text-foreground group-data-[disabled=true]/field:group-data-[orientation=horizontal]/field:text-disabled-foreground",
        className
      )}
      {...props}
    >
      {children}
      {required && (
        <span aria-hidden="true" className="text-destructive-subtle-foreground">
          *
        </span>
      )}
      {help && (
        <Icon icon={HelpCircleIcon} size={14} className="text-icon-tertiary" />
      )}
    </Label>
  )
}

function FieldTitle({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="field-label"
      className={cn(
        "flex w-fit items-center gap-2 text-sm font-medium text-foreground group-data-[disabled=true]/field:text-disabled-foreground",
        className
      )}
      {...props}
    />
  )
}

/** Helper text below the field: Body/SM/Regular, Text/Tertiary. */
function FieldDescription({ className, ...props }: React.ComponentProps<"p">) {
  return (
    <p
      data-slot="field-description"
      className={cn(
        "text-start text-xs font-normal text-muted-foreground group-data-[disabled=true]/field:text-disabled-foreground [&>a]:font-bold [&>a]:text-brand-subtle-foreground",
        className
      )}
      {...props}
    />
  )
}

function FieldSeparator({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div data-slot="field-separator" className={cn("py-2", className)} {...props}>
      <Separator />
    </div>
  )
}

/** The error under a field: Text/Danger saying how to fix it, with a 14 px alert-circle (Input) or without (`icon={false}`, Select). */
function FieldError({
  className,
  children,
  icon = true,
  ...props
}: React.ComponentProps<"div"> & { icon?: boolean }) {
  if (children === undefined || children === null || children === "") {
    return null
  }

  return (
    <div
      role="alert"
      data-slot="field-error"
      className={cn(
        "flex items-center gap-1 text-xs font-normal text-destructive-subtle-foreground",
        className
      )}
      {...props}
    >
      {icon && (
        <Icon icon={AlertCircleIcon} size={14} className="text-icon-destructive" />
      )}
      <span>{children}</span>
    </div>
  )
}

export {
  Field,
  FieldLabel,
  FieldDescription,
  FieldError,
  FieldGroup,
  FieldLegend,
  FieldSeparator,
  FieldSet,
  FieldContent,
  FieldTitle,
}
