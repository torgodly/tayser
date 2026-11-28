<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * Where a banner shows in the customer app (A-6.1).
 */
enum BannerPlacement: string
{
    use HasTranslatedLabel;

    case Home = 'home';
    case Category = 'category';
}
