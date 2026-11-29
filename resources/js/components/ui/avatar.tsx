import * as React from "react"
import { Avatar as AvatarPrimitive } from "@base-ui/react/avatar"
import { UserIcon } from "@hugeicons/core-free-icons"
import { cva, type VariantProps } from "class-variance-authority"
import { useTranslation } from "react-i18next"

import { Icon } from "@/components/ui/icon"
import { cn } from "@/lib/utils"

const avatarVariants = cva(
  "group/avatar relative inline-flex shrink-0 items-center justify-center border border-border-subtle font-bold text-brand-subtle-foreground select-none",
  {
    variants: {
      type: {
        person: "rounded-full bg-brand-subtle",
        icon: "rounded-full border-transparent bg-muted text-icon-secondary",
        merchant: "bg-brand-muted",
      },
      size: {
        xs: "size-6 text-[10px]/[14px] font-medium [&_svg]:size-3.5",
        sm: "size-8 text-xs [&_svg]:size-4",
        md: "size-10 text-sm [&_svg]:size-5",
        lg: "size-12 text-base [&_svg]:size-6",
        xl: "size-16 text-xl [&_svg]:size-7",
      },
    },
    compoundVariants: [
      { type: "merchant", size: "xs", className: "rounded-sm" },
      { type: "merchant", size: "sm", className: "rounded-md" },
      { type: "merchant", size: "md", className: "rounded-[10px]" },
      { type: "merchant", size: "lg", className: "rounded-lg" },
      { type: "merchant", size: "xl", className: "rounded-xl" },
    ],
    defaultVariants: { type: "person", size: "md" },
  }
)

type AvatarProps = AvatarPrimitive.Root.Props &
  VariantProps<typeof avatarVariants> & {
    online?: boolean
  }

/** The Figma Avatar: person (round initials), icon, or merchant (rounded square) at xs 24 … xl 64; `online` adds the green status dot and a spoken "online". */
function Avatar({ className, type, size, online = false, children, ...props }: AvatarProps) {
  const { t } = useTranslation("ui")

  return (
    <AvatarPrimitive.Root
      data-slot="avatar"
      data-size={size ?? "md"}
      className={cn(avatarVariants({ type, size }), className)}
      {...props}
    >
      {type === "icon" ? <Icon icon={UserIcon} /> : children}
      {online && (
        <>
          <span
            data-slot="avatar-status"
            aria-hidden="true"
            className="absolute -end-px bottom-0 size-[max(8px,22%)] rounded-full bg-success inset-ring-[1.5px] inset-ring-surface group-data-[size=md]/avatar:size-[9px]"
          />
          <span className="sr-only">{t("avatar.online")}</span>
        </>
      )}
    </AvatarPrimitive.Root>
  )
}

function AvatarImage({ className, ...props }: AvatarPrimitive.Image.Props) {
  return (
    <AvatarPrimitive.Image
      data-slot="avatar-image"
      className={cn("aspect-square size-full rounded-[inherit] object-cover", className)}
      {...props}
    />
  )
}

/** Initials (or a logo letter) shown until, or instead of, the image. */
function AvatarFallback({ className, ...props }: AvatarPrimitive.Fallback.Props) {
  return (
    <AvatarPrimitive.Fallback
      data-slot="avatar-fallback"
      className={cn("flex size-full items-center justify-center", className)}
      {...props}
    />
  )
}

export { Avatar, AvatarImage, AvatarFallback, avatarVariants }
