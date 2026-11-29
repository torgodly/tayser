<?php

declare(strict_types=1);

namespace App\Support\Navigation;

/**
 * A portal's navigation registry: the rail groups and tree pages in design order (docs/spec/*-web.md §2).
 * Each portal keeps its registry in one class so a page can be swapped from placeholder to real in one place.
 */
interface PortalNavigation
{
    /**
     * @return list<NavGroup>
     */
    public function groups(): array;

    /**
     * @return list<NavShortcut>
     */
    public function shortcuts(): array;
}
