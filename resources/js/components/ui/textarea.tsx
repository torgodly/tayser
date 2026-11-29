import * as React from "react"
import { Field as FieldPrimitive } from "@base-ui/react/field"
import { useTranslation } from "react-i18next"

import { useFieldRequired } from "@/components/ui/field"
import { fieldSurface } from "@/components/ui/input"
import { formatNumber } from "@/lib/format"
import { cn } from "@/lib/utils"

type TextareaProps = React.ComponentProps<"textarea"> & {
  /** Shows the in-field "52 / 200" counter at the inline end; needs `maxLength`. */
  showCount?: boolean
}

/**
 * The Figma Text Area (h112, px12 py10): the Input field surface, multi-line, growing with its content,
 * with an optional character counter announced politely. Works with Field (label, helper, error wiring).
 */
function Textarea({
  className,
  showCount = false,
  maxLength,
  value,
  defaultValue,
  onChange,
  ...props
}: TextareaProps) {
  const { t, i18n } = useTranslation("ui")
  const required = useFieldRequired()
  const [uncontrolledLength, setUncontrolledLength] = React.useState(
    String(defaultValue ?? "").length
  )
  const length = value === undefined ? uncontrolledLength : String(value).length
  const counted = showCount && maxLength !== undefined

  const textarea = (
    <FieldPrimitive.Control
      render={
        <textarea
          data-slot="textarea"
          aria-required={required || undefined}
          maxLength={maxLength}
          value={value}
          defaultValue={defaultValue}
          onChange={(event) => {
            setUncontrolledLength(event.currentTarget.value.length)
            onChange?.(event)
          }}
          className={cn(
            fieldSurface,
            "flex field-sizing-content min-h-28 resize-none px-3 py-2.5 text-sm",
            counted && "pb-8",
            className
          )}
          {...props}
        />
      }
    />
  )

  if (!counted) {
    return textarea
  }

  return (
    <div data-slot="textarea-wrapper" className="relative w-full">
      {textarea}
      <span
        data-slot="textarea-count"
        aria-live="polite"
        className="pointer-events-none absolute end-3 bottom-2.5 text-xs text-muted-foreground"
      >
        <span aria-hidden="true" dir="ltr">
          {t("count", {
            current: formatNumber(length, i18n.language),
            max: formatNumber(maxLength, i18n.language),
          })}
        </span>
        <span className="sr-only">
          {t("count_spoken", {
            current: formatNumber(length, i18n.language),
            max: formatNumber(maxLength, i18n.language),
          })}
        </span>
      </span>
    </div>
  )
}

export { Textarea }
