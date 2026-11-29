<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

use Illuminate\Support\Str;

/**
 * Arabic and English labels for a Plans, Deductions, merchant-transfer or flag enum, read from the
 * domains' shared `lang/{ar,en}/collections.php` under `enums.<snake_class>.<value>` (ADR 0006
 * per-domain labels).
 */
trait LabelledInCollections
{
    public function label(?string $locale = null): string
    {
        $group = Str::snake(class_basename(static::class));

        return (string) __("collections.enums.{$group}.{$this->value}", [], $locale);
    }
}
