<?php

declare(strict_types=1);

namespace App\Actions\Navigation;

use App\Enums\Identity\Portal;
use App\Http\Portals\PortalContext;
use App\Models\User;
use App\Support\Navigation\NavGroup;
use App\Support\Navigation\NavItem;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A nav page that is not built yet: the portal shell with a "قريباً" empty state, so navigation works end to end.
 * The route carries the nav item key (`navItem` default); the page is reachable only with the item's permission.
 */
class ShowPlaceholderPage
{
    use AsAction;

    /**
     * @return array{page: string}
     */
    public function handle(Portal $portal, string $key): array
    {
        return ['page' => $this->item($portal, $key)->key];
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();
        $item = $this->item(PortalContext::of($request), $this->key($request));

        return $user instanceof User && ($item->permission === null || $user->hasPermissionTo($item->permission));
    }

    public function asController(ActionRequest $request): Response
    {
        $portal = PortalContext::of($request);

        return Inertia::render("{$portal->value}/placeholder", $this->handle($portal, $this->key($request)));
    }

    private function key(ActionRequest $request): string
    {
        $key = $request->route('navItem');

        return is_string($key) ? $key : abort(404);
    }

    private function item(Portal $portal, string $key): NavItem
    {
        $item = collect($portal->navigation()->groups())
            ->flatMap(fn (NavGroup $group): array => $group->items)
            ->first(fn (NavItem $item): bool => $item->key === $key && $item->isPlaceholder());

        return $item instanceof NavItem ? $item : abort(404);
    }
}
