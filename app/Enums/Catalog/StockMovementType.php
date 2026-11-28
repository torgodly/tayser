<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * One change to a branch stock row: the Orders domain reserves, releases and commits; staff adjust.
 */
enum StockMovementType: string
{
    use HasTranslatedLabel;

    case Reserve = 'reserve';
    case Release = 'release';
    case Commit = 'commit';
    case Adjust = 'adjust';
}
