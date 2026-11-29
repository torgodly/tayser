<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

use Illuminate\Support\Str;

/**
 * Arabic and English labels for an Orders or Sales enum, read from the domain's own
 * `lang/{ar,en}/orders.php` under `enums.<snake_class>.<value>` (ADR 0006 per-domain labels).
 */
trait LabelledInOrders
{
    public function label(?string $locale = null): string
    {
        $group = Str::snake(class_basename(static::class));

        return (string) __("orders.enums.{$group}.{$this->value}", [], $locale);
    }
}
