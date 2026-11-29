<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Data\Catalog\VariantDetails;

/**
 * The MW-2.1 / MW-2.2 «الخيارات» picker: option groups (e.g. اللون: أسود، أزرق; السعة: 256GB)
 * expanded into one variant per combination.
 */
final class ProductVariants
{
    /**
     * @param  array<int, mixed>  $groups  list of {name, values[]}
     * @return list<VariantDetails>
     */
    public static function combinations(array $groups): array
    {
        $combinations = [[]];

        foreach ($groups as $group) {
            if (! is_array($group) || ! is_string($group['name'] ?? null) || ! is_array($group['values'] ?? null)) {
                continue;
            }

            $next = [];

            foreach ($combinations as $options) {
                foreach (array_unique(array_filter($group['values'], is_string(...))) as $value) {
                    $next[] = [...$options, trim($group['name']) => trim($value)];
                }
            }

            $combinations = $next;
        }

        return $combinations === [[]] ? [] : array_map(
            fn (array $options, int $position): VariantDetails => new VariantDetails($options, position: $position),
            $combinations,
            array_keys($combinations),
        );
    }
}
