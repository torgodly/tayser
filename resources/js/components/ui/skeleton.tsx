import { cn } from "@/lib/utils"

/** The Figma Skeleton block (radius 6; pass rounded-full / rounded-lg for circles and blocks): Skeleton/Bg with a Skeleton/Shine sweep moving right to left (1200 ms, linear); static with reduced motion. */
function Skeleton({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="skeleton"
      aria-hidden="true"
      className={cn(
        "animate-shimmer rounded-sm bg-skeleton bg-linear-to-r from-skeleton via-skeleton-shine to-skeleton bg-size-[200%_100%] motion-reduce:animate-none",
        className
      )}
      {...props}
    />
  )
}

export { Skeleton }
