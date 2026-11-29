import * as React from "react"

import { fieldSurface } from "@/components/ui/input"
import { cn } from "@/lib/utils"

/** The Figma Text Area: the Input field surface, multi-line, growing with its content. */
function Textarea({ className, ...props }: React.ComponentProps<"textarea">) {
  return (
    <textarea
      data-slot="textarea"
      className={cn(
        fieldSurface,
        "flex field-sizing-content min-h-24 px-2.5 py-2 text-sm",
        className
      )}
      {...props}
    />
  )
}

export { Textarea }
