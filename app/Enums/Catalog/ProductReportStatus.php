<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * Tayser's handling of a product report (A-6.1).
 */
enum ProductReportStatus: string
{
    use HasTranslatedLabel;

    case Open = 'open';
    case Hidden = 'hidden';
    case Dismissed = 'dismissed';
}
