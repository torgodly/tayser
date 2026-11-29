import * as React from "react"
import { Field as FieldPrimitive } from "@base-ui/react/field"
import { AlertCircleIcon, HelpCircleIcon } from "@hugeicons/core-free-icons"
import { cva, type VariantProps } from "class-variance-authority"
import { useTranslation } from "react-i18next"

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
        "flex-row items-start gap-2.5 *:data-[slot=field-label]:flex-auto",
    },
  },
  defaultVariants: { orientation: "vertical" },
})

/** Set by `Field`; `null` means the part is rendered standalone, outside any Field. */
const FieldContext = React.createContext<{ required: boolean } | null>(null)

/** Whether the surrounding Field is required; kit controls set `aria-required` from it. */
function useFieldRequired(): boolean {
  return React.useContext(FieldContext)?.required ?? false
}

/**
 * Whether a kit Field wraps this part. Base UI Field parts throw (error #28) outside `Field.Root`,
 * so the label, helper and error fall back to plain markup when this is false.
 */
function useInsideField(): boolean {
  return React.useContext(FieldContext) !== null
}

type FieldProps = Omit<FieldPrimitive.Root.Props, "className"> &
  VariantProps<typeof fieldVariants> & {
    className?: string
    /** Marks the control `aria-required` and the label with a star plus a spoken "required". */
    required?: boolean
  }

/**
 * One form control with its label, helper and error (Figma Input anatomy: label, field, helper; gap 6).
 * Built on Base UI Field: the label, `FieldDescription` and `FieldError` are linked to the control
 * (`aria-labelledby`, `aria-describedby`), and `invalid` sets `aria-invalid`.
 */
function Field({
  className,
  orientation = "vertical",
  required = false,
  ...props
}: FieldProps) {
  return (
    <FieldContext value={{ required }}>
      <FieldPrimitive.Root
        role="group"
        data-slot="field"
        data-orientation={orientation}
        className={cn(fieldVariants({ orientation }), className)}
        {...props}
      />
    </FieldContext>
  )
}

function FieldContent({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="field-content"
      className={cn("flex flex-1 flex-col gap-0.5", className)}
      {...props}
    />
  )
}

type FieldLabelProps = Omit<React.ComponentProps<"label">, "ref"> & {
  required?: boolean
  help?: boolean
}

/**
 * The field label; `required` (or a required Field) adds the Text/Danger star and a spoken "required", `help` a 14 px help icon.
 * Outside a Field it is a plain `<label>`: pass `htmlFor` to link it to its control.
 */
function FieldLabel({
  className,
  required,
  help = false,
  children,
  ...props
}: FieldLabelProps) {
  const { t } = useTranslation("ui")
  const fieldRequired = useFieldRequired()
  const isRequired = required ?? fieldRequired
  const insideField = useInsideField()
  const labelProps = {
    "data-slot": "field-label",
    className: cn(
      "w-fit group-has-[[data-size=lg]]/field:text-sm group-data-[orientation=horizontal]/field:text-sm group-data-[orientation=horizontal]/field:text-foreground group-data-disabled/field:text-disabled-foreground group-has-[[data-slot=input-group-control][data-disabled],[data-slot=input][data-disabled],[data-slot=textarea][data-disabled],[data-slot=select-trigger][data-disabled],[data-slot=checkbox][data-disabled],[data-slot=switch][data-disabled],[data-slot=radio-group-item][data-disabled]]/field:text-disabled-foreground",
      className
    ),
    ...props,
  }
  const content = (
    <>
      {children}
      {isRequired && (
        <>
          <span aria-hidden="true" className="text-xs text-destructive-subtle-foreground">
            *
          </span>
          {" "}
          <span className="sr-only">{t("required")}</span>
        </>
      )}
      {help && (
        <Icon icon={HelpCircleIcon} size={14} className="text-icon-tertiary" />
      )}
    </>
  )

  if (!insideField) {
    return <Label {...labelProps}>{content}</Label>
  }

  return (
    <FieldPrimitive.Label render={<Label />} {...labelProps}>
      {content}
    </FieldPrimitive.Label>
  )
}

function FieldTitle({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="field-label"
      className={cn(
        "flex w-fit items-center gap-2 text-sm font-medium text-foreground group-data-disabled/field:text-disabled-foreground",
        className
      )}
      {...props}
    />
  )
}

/**
 * Helper text below the field: Body/SM/Regular, Text/Tertiary (also when disabled); linked to the control by `aria-describedby`.
 * Outside a Field it is a plain `<p>`: give it an `id` and point the control's `aria-describedby` at it.
 */
function FieldDescription({ className, ...props }: Omit<React.ComponentProps<"p">, "ref">) {
  const insideField = useInsideField()
  const descriptionProps = {
    "data-slot": "field-description",
    className: cn(
      "text-start text-xs font-normal text-muted-foreground [&>a]:font-bold [&>a]:text-brand-subtle-foreground",
      className
    ),
    ...props,
  }

  if (!insideField) {
    return <p {...descriptionProps} />
  }

  return <FieldPrimitive.Description {...descriptionProps} />
}

function FieldSeparator({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div data-slot="field-separator" className={cn("py-2", className)} {...props}>
      <Separator />
    </div>
  )
}

/**
 * The error under a field: Text/Danger saying how to fix it, with a 14 px alert-circle (Input) or without (`icon={false}`, Select).
 * It is linked to the control by `aria-describedby`; it is announced (`role="alert"`) only when it appears after the first render.
 * Outside a Field it is a plain `<div>` with the same announcement rule: give it an `id` for the control's `aria-describedby`.
 */
function FieldError({
  className,
  children,
  icon = true,
  ...props
}: Omit<React.ComponentProps<"div">, "ref"> & { icon?: boolean }) {
  const insideField = useInsideField()
  const hasMessage = children !== undefined && children !== null && children !== ""
  const [shownOnMount] = React.useState(hasMessage)

  if (!hasMessage) {
    return null
  }

  const errorProps = {
    role: shownOnMount ? undefined : "alert",
    "data-slot": "field-error",
    className: cn(
      "flex items-center gap-1 text-xs font-normal text-destructive-subtle-foreground",
      className
    ),
    ...props,
  }
  const content = (
    <>
      {icon && (
        <Icon icon={AlertCircleIcon} size={14} className="text-icon-destructive" />
      )}
      <span>{children}</span>
    </>
  )

  if (!insideField) {
    return <div {...errorProps}>{content}</div>
  }

  return (
    <FieldPrimitive.Error match {...errorProps}>
      {content}
    </FieldPrimitive.Error>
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
  useFieldRequired,
}
