<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * A banner's editorial status; whether it shows also depends on its schedule (A-6.1).
 */
enum BannerStatus: string
{
    use HasTranslatedLabel;

    case Draft = 'draft';
    case Published = 'published';
    case Withdrawn = 'withdrawn';
}
