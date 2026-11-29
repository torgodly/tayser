<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

use Illuminate\Support\Str;

/**
 * Arabic and English labels for a Fulfilment enum, read from the domain's own
 * `lang/{ar,en}/fulfilment.php` under `enums.<snake_class>.<value>` (ADR 0006 per-domain labels).
 */
trait LabelledInFulfilment
{
    public function label(?string $locale = null): string
    {
        $group = Str::snake(class_basename(static::class));

        return (string) __("fulfilment.enums.{$group}.{$this->value}", [], $locale);
    }
}
