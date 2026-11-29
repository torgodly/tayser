<?php

declare(strict_types=1);

namespace App\Support\Navigation;

/**
 * A rail section and the pages its tree panel lists (Sidebar · Tree 2174:2906). Bottom groups (help, settings)
 * sit under the rail's spacer, after the notifications bell, instead of in the main rail.
 */
final readonly class NavGroup
{
    /**
     * @param  list<NavItem>  $items
     */
    public function __construct(
        public string $key,
        public array $items,
        public bool $bottom = false,
    ) {}
}
