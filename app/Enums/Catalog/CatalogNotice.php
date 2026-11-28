<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * What the Catalog tells a merchant's product team about (GS1-07, MW-2.3, MW-2.4).
 */
enum CatalogNotice: string
{
    use HasTranslatedLabel;

    case ProductHidden = 'product_hidden';
    case ProductUnhidden = 'product_unhidden';
    case CategorySaleModeChanged = 'category_sale_mode_changed';
    case BundleAutoStopped = 'bundle_auto_stopped';
    case BundleResumed = 'bundle_resumed';
    case ImportFinished = 'import_finished';
}
