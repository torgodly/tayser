import * as React from "react"

import { cn } from "@/lib/utils"

/** A form label in Body/SM/Medium (12/18) Text/Secondary; greys out with a disabled field. */
function Label({ className, ...props }: React.ComponentProps<"label">) {
  return (
    <label
      data-slot="label"
      className={cn(
        "flex items-center gap-1 text-xs font-medium text-foreground-secondary select-none group-data-[disabled=true]/field:pointer-events-none group-data-[disabled=true]/field:text-disabled-foreground peer-disabled:cursor-not-allowed peer-disabled:text-disabled-foreground",
        className
      )}
      {...props}
    />
  )
}

export { Label }
