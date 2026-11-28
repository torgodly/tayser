<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * What a customer reports about a product (A-6.1).
 */
enum ProductReportType: string
{
    use HasTranslatedLabel;

    case Price = 'price';
    case Misleading = 'misleading';
    case Prohibited = 'prohibited';
    case Other = 'other';
}
