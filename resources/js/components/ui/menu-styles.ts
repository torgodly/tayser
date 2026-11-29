/**
 * Shared Figma Menu / Menu Item classes for DropdownMenu, Select and filter menus.
 * Menu: Surface, 1 px Border/Default, radius 12, padding 6, gap 2, Shadow/MD.
 * Item: h38, px10 py8, gap10, radius 6, Body/MD/Medium, 18 px leading icons; Hover Background/Hover; Selected Brand-Subtle + Text/Brand.
 * Reduced motion keeps the fade and drops the zoom.
 */
export const menuSurface =
  "flex flex-col gap-0.5 rounded-lg border border-border bg-popover p-1.5 text-popover-foreground shadow-md outline-none duration-150 data-open:animate-in data-open:fade-in-0 data-open:zoom-in-95 data-closed:animate-out data-closed:fade-out-0 data-closed:zoom-out-95 motion-reduce:data-open:zoom-in-100 motion-reduce:data-closed:zoom-out-100"

export const menuItem =
  "group/menu-item relative flex min-h-9.5 cursor-default items-center gap-2.5 rounded-sm px-2.5 py-2 text-sm font-medium text-foreground outline-hidden select-none data-highlighted:bg-hover data-disabled:pointer-events-none data-disabled:text-disabled-foreground [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4.5 [&_svg:not([class*='text-'])]:text-icon-secondary data-disabled:[&_svg]:text-icon-disabled"

export const menuItemSelected =
  "data-[selected]:bg-brand-subtle data-[selected]:text-brand-subtle-foreground data-checked:bg-brand-subtle data-checked:text-brand-subtle-foreground"
