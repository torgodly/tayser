import { cn } from "@/lib/utils"

/** A keyboard hint (the search field's ⌘K): 1 px Border/Default, radius 4, px 6, Body/SM/Regular Text/Tertiary. */
function Kbd({ className, ...props }: React.ComponentProps<"kbd">) {
  return (
    <kbd
      data-slot="kbd"
      dir="ltr"
      className={cn(
        "pointer-events-none inline-flex h-5 items-center justify-center gap-0.5 rounded-xs border border-border px-1.5 font-sans text-xs text-muted-foreground select-none",
        className
      )}
      {...props}
    />
  )
}

export { Kbd }
