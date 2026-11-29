<?php

declare(strict_types=1);

namespace App\Actions\Navigation;

use App\Enums\Identity\Portal;
use App\Models\User;
use App\Support\Navigation\NavGroup;
use App\Support\Navigation\NavItem;
use App\Support\Navigation\NavShortcut;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The signed-in user's sidebar: the portal's groups and pages they may open (hidden otherwise), which group is
 * open and which page is current (Changelog v2.1), and the shortcuts whose page they can reach.
 */
class BuildNavigation
{
    use AsAction;

    /**
     * @return array{
     *     groups: list<array{key: string, bottom: bool, items: list<array{key: string, href: string, current: bool}>}>,
     *     current: array{group: string|null, item: string|null},
     *     shortcuts: list<array{key: string, tone: string, href: string}>
     * }
     */
    public function handle(User $user, Portal $portal, ?string $currentRoute): array
    {
        $navigation = $portal->navigation();
        $groups = collect($navigation->groups())
            ->map(fn (NavGroup $group): NavGroup => new NavGroup($group->key, $this->visibleItems($user, $group), $group->bottom))
            ->reject(fn (NavGroup $group): bool => $group->items === [])
            ->values();
        $holds = fn (bool $owner): ?NavGroup => $groups->first(fn (NavGroup $group): bool => collect($group->items)
            ->contains(fn (NavItem $item): bool => ($item->link !== $owner) && $this->isCurrent($portal, $item, $currentRoute)));
        $currentGroup = $holds(true) ?? $holds(false);
        $currentItem = $currentGroup === null ? null : collect($currentGroup->items)
            ->first(fn (NavItem $item): bool => $this->isCurrent($portal, $item, $currentRoute));

        return [
            'groups' => array_values($groups->map(fn (NavGroup $group): array => [
                'key' => $group->key,
                'bottom' => $group->bottom,
                'items' => array_map(fn (NavItem $item): array => [
                    'key' => $item->key,
                    'href' => route($this->routeName($portal, $item), absolute: false),
                    'current' => $this->isCurrent($portal, $item, $currentRoute),
                ], $group->items),
            ])->all()),
            'current' => ['group' => $currentGroup?->key, 'item' => $currentItem?->key],
            'shortcuts' => $this->shortcuts($navigation->shortcuts(), array_values($groups->flatMap(fn (NavGroup $group): array => $group->items)->all()), $portal),
        ];
    }

    /**
     * @return list<NavItem>
     */
    private function visibleItems(User $user, NavGroup $group): array
    {
        return array_values(array_filter(
            $group->items,
            fn (NavItem $item): bool => $item->permission === null || $user->hasPermissionTo($item->permission),
        ));
    }

    /**
     * @param  list<NavShortcut>  $shortcuts
     * @param  list<NavItem>  $visible
     * @return list<array{key: string, tone: string, href: string}>
     */
    private function shortcuts(array $shortcuts, array $visible, Portal $portal): array
    {
        $items = collect($visible)->keyBy(fn (NavItem $item): string => $item->key);

        return array_values(collect($shortcuts)
            ->filter(fn (NavShortcut $shortcut): bool => $items->has($shortcut->item))
            ->map(fn (NavShortcut $shortcut): array => [
                'key' => $shortcut->key,
                'tone' => $shortcut->tone,
                'href' => route($this->routeName($portal, $items->get($shortcut->item)), $shortcut->query, absolute: false),
            ])
            ->values()
            ->all());
    }

    private function isCurrent(Portal $portal, NavItem $item, ?string $currentRoute): bool
    {
        if ($currentRoute === null) {
            return false;
        }

        return $currentRoute === $this->routeName($portal, $item)
            || ($item->activeOn !== null && Str::is("{$portal->value}.{$item->activeOn}", $currentRoute));
    }

    private function routeName(Portal $portal, NavItem $item): string
    {
        return "{$portal->value}.{$item->route}";
    }
}
