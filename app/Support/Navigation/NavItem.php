<?php

declare(strict_types=1);

namespace App\Support\Navigation;

use BackedEnum;

/**
 * One page in a portal's sidebar tree. `route` is relative to the portal (`orders` → `merchant.orders`).
 * A placeholder item also registers its route (GET `path`) to the "قريباً" page until a frontend engineer
 * replaces the entry with the real page's action. A link item points at a page another group owns (it is
 * highlighted there too, but only decides which group is open when no owning item is visible). `activeOn`
 * widens what counts as current to a route pattern (`settings.*`).
 */
final readonly class NavItem
{
    private function __construct(
        public string $key,
        public string $route,
        public ?string $placeholderPath,
        public ?BackedEnum $permission,
        public bool $link = false,
        public ?string $activeOn = null,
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

    /**
     * The same item, current on every route matching `pattern` (relative to the portal).
     */
    public function activeOn(string $pattern): self
    {
        return new self($this->key, $this->route, $this->placeholderPath, $this->permission, $this->link, $pattern);
    }

    /**
     * The same item as a second entry: highlighted, but its group is not the owner (see `link()`).
     */
    public function asLink(): self
    {
        return new self($this->key, $this->route, $this->placeholderPath, $this->permission, true, $this->activeOn);
    }

    public function isPlaceholder(): bool
    {
        return $this->placeholderPath !== null;
    }
}
