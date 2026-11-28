<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

use Illuminate\Support\Str;

/**
 * Arabic and English labels for a backed enum, read from `lang/{ar,en}/enums.php` under the
 * enum's snake-cased class name: `enums.bundle_status.auto_stopped`.
 */
trait HasTranslatedLabel
{
    public function label(?string $locale = null): string
    {
        $group = Str::snake(class_basename(static::class));

        return (string) __("enums.{$group}.{$this->value}", [], $locale);
    }
}
