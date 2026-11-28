<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * A merchant bundle's status (MW-2.4); auto-stopped while a contained product is sold out.
 */
enum BundleStatus: string
{
    use HasTranslatedLabel;

    case Active = 'active';
    case Stopped = 'stopped';
    case AutoStopped = 'auto_stopped';
}
