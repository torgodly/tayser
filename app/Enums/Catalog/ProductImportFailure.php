<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * Why an Excel product import changed nothing (MW-2.3).
 */
enum ProductImportFailure: string
{
    use HasTranslatedLabel;

    case InvalidFile = 'invalid_file';
    case ColumnsChanged = 'columns_changed';
    case NoRows = 'no_rows';
    case AllRowsInvalid = 'all_rows_invalid';
}
