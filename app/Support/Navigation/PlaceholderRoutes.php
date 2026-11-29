<?php

declare(strict_types=1);

namespace App\Support\Navigation;

use App\Actions\Navigation\ShowPlaceholderPage;
use App\Enums\Identity\Portal;
use Illuminate\Support\Facades\Route;

/**
 * Registers a GET route for every placeholder page in a portal's nav registry (inside the portal's signed-in
 * route group), named after the item's route so the sidebar and Wayfinder can link to it today.
 */
final class PlaceholderRoutes
{
    public static function register(Portal $portal): void
    {
        foreach ($portal->navigation()->groups() as $group) {
            foreach ($group->items as $item) {
                if ($item->placeholderPath !== null) {
                    Route::get($item->placeholderPath, ShowPlaceholderPage::class)
                        ->name($item->route)
                        ->defaults('navItem', $item->key);
                }
            }
        }
    }
}
