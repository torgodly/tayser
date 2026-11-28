<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * Where an Excel product import stands (MW-2.3).
 */
enum ProductImportStatus: string
{
    use HasTranslatedLabel;

    case Processing = 'processing';
    case Completed = 'completed';
    case Partial = 'partial';
    case Failed = 'failed';
}
