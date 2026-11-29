<?php

declare(strict_types=1);

namespace App\Support\Navigation;

use BackedEnum;

/**
 * One page in a portal's sidebar tree. `route` is relative to the portal (`orders` → `merchant.orders`).
 * A placeholder item also registers its route (GET `path`) to the "قريباً" page until a frontend engineer
 * replaces the entry with the real page's action. A link item points at a page another group owns (it is
 * highlighted there too, but never decides which group is open).
 */
final readonly class NavItem
{
    private function __construct(
        public string $key,
        public string $route,
        public ?string $placeholderPath,
        public ?BackedEnum $permission,
        public bool $link = false,
    ) {}

    /**
     * A page that already has its own route and action.
     */
    public static function page(string $key, string $route, ?BackedEnum $permission): self
    {
        return new self($key, $route, null, $permission);
    }

    /**
     * A page that is not built yet: its route shows the placeholder page at `path`.
     */
    public static function placeholder(string $key, string $path, ?BackedEnum $permission): self
    {
        return new self($key, str_replace('/', '.', $path), $path, $permission);
    }

    /**
     * A second entry for a page that lives in another group.
     */
    public static function link(string $key, string $route, ?BackedEnum $permission): self
    {
        return new self($key, $route, null, $permission, link: true);
    }

    public function isPlaceholder(): bool
    {
        return $this->placeholderPath !== null;
    }
}
