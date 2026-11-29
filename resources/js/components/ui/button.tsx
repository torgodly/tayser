import { Button as ButtonPrimitive } from "@base-ui/react/button"
import { Loading03Icon } from "@hugeicons/core-free-icons"
import { cva, type VariantProps } from "class-variance-authority"
import { useTranslation } from "react-i18next"

import { Icon } from "@/components/ui/icon"
import { cn } from "@/lib/utils"

const buttonVariants = cva(
  "group/button inline-flex shrink-0 items-center justify-center font-medium whitespace-nowrap transition-[color,background-color,border-color,box-shadow] duration-150 ease-standard outline-none select-none focus-visible:shadow-focus disabled:pointer-events-none data-loading:pointer-events-none [&_svg]:pointer-events-none [&_svg]:shrink-0",
  {
    variants: {
      variant: {
        default:
          "bg-primary text-primary-foreground hover:bg-primary-hover active:bg-primary-pressed disabled:not-data-loading:bg-primary-disabled disabled:not-data-loading:text-primary-disabled-foreground",
        secondary:
          "bg-secondary text-secondary-foreground hover:bg-secondary-hover active:bg-pressed disabled:not-data-loading:bg-disabled disabled:not-data-loading:text-disabled-foreground aria-expanded:bg-secondary-hover",
        tinted:
          "bg-tinted text-tinted-foreground hover:bg-tinted-hover active:bg-tinted-hover disabled:not-data-loading:bg-disabled disabled:not-data-loading:text-disabled-foreground",
        outline:
          "border border-border bg-outline text-foreground shadow-xs hover:bg-outline-hover focus-visible:border-ring active:bg-pressed active:shadow-none data-loading:shadow-none disabled:not-data-loading:border-transparent disabled:not-data-loading:bg-disabled disabled:not-data-loading:text-disabled-foreground disabled:not-data-loading:shadow-none aria-expanded:bg-outline-hover [&_svg:not([class*='text-'])]:text-icon-secondary disabled:[&_svg:not([class*='text-'])]:text-icon-disabled",
        ghost:
          "text-foreground hover:bg-hover active:bg-pressed disabled:not-data-loading:text-disabled-foreground aria-expanded:bg-hover [&_svg:not([class*='text-'])]:text-icon-secondary disabled:[&_svg:not([class*='text-'])]:text-icon-disabled",
        destructive:
          "bg-destructive text-destructive-foreground hover:bg-destructive-hover active:bg-destructive-hover disabled:not-data-loading:bg-disabled disabled:not-data-loading:text-disabled-foreground",
        link: "px-0 text-brand-subtle-foreground disabled:not-data-loading:text-disabled-foreground",
      },
      size: {
        sm: "h-8 gap-1 rounded-md px-2.5 text-xs [&_svg:not([class*='size-'])]:size-4",
        default:
          "h-9 gap-1.5 rounded-md px-3 text-sm [&_svg:not([class*='size-'])]:size-4",
        lg: "h-11 gap-2 rounded-lg px-4 text-base [&_svg:not([class*='size-'])]:size-5",
        xl: "h-13 gap-2 rounded-xl px-5 text-base [&_svg:not([class*='size-'])]:size-5",
        "icon-sm": "size-8 rounded-md [&_svg:not([class*='size-'])]:size-4",
        icon: "size-9 rounded-md [&_svg:not([class*='size-'])]:size-5",
        "icon-lg": "size-11 rounded-md [&_svg:not([class*='size-'])]:size-5",
      },
    },
    compoundVariants: [
      { variant: "link", className: "px-0" },
      {
        variant: "default",
        size: ["icon-sm", "icon", "icon-lg"],
        className:
          "disabled:not-data-loading:bg-disabled disabled:not-data-loading:text-icon-disabled",
      },
    ],
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  }
)

type ButtonProps = ButtonPrimitive.Props &
  VariantProps<typeof buttonVariants> & {
    /** Shows loading-03 and ignores presses while keeping focus; passing the prop (even `false`) adds a polite "loading" announcement. */
    loading?: boolean
  }

/**
 * The Figma Button and Icon Button: 7 styles × sm/md/lg/xl (+ square icon sizes).
 * `loading` shows loading-03 at the start (16 px, 20 px in lg/xl, in the style's icon colour) and blocks presses and
 * double submits while the button stays focusable (`aria-disabled`, `aria-busy`), so keyboard focus is not lost.
 */
function Button({
  className,
  variant = "default",
  size = "default",
  loading,
  disabled,
  children,
  ...props
}: ButtonProps) {
  const { t } = useTranslation("ui")
  const isLoading = loading === true

  const button = (
    <ButtonPrimitive
      data-slot="button"
      data-loading={isLoading || undefined}
      aria-busy={isLoading || undefined}
      disabled={disabled === true || isLoading}
      focusableWhenDisabled={isLoading && disabled !== true}
      className={cn(buttonVariants({ variant, size }), className)}
      {...props}
    >
      {isLoading && (
        <Icon
          data-slot="spinner"
          icon={Loading03Icon}
          className={cn(
            "animate-spin motion-reduce:animate-none",
            variant === "secondary" && "text-icon"
          )}
        />
      )}
      {children}
    </ButtonPrimitive>
  )

  if (loading === undefined) {
    return button
  }

  return (
    <>
      {button}
      <span role="status" className="sr-only">
        {isLoading ? t("loading") : null}
      </span>
    </>
  )
}

export { Button, buttonVariants }
export type { ButtonProps }
