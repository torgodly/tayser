<?php

declare(strict_types=1);

return [
    'product_status' => ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'],
    'bundle_status' => ['active' => 'Active', 'stopped' => 'Stopped', 'auto_stopped' => 'Stopped automatically'],
    'product_import_status' => ['processing' => 'Importing', 'completed' => 'All imported', 'partial' => 'Partly imported', 'failed' => 'Nothing imported'],
    'product_import_failure' => [
        'invalid_file' => 'Not a valid Excel file',
        'columns_changed' => 'The file columns changed',
        'no_rows' => 'The file is empty',
        'all_rows_invalid' => 'Every row has errors',
    ],
    'product_question_status' => ['unanswered' => 'Awaiting reply', 'published' => 'Published', 'hidden' => 'Hidden'],
    'product_report_type' => ['price' => 'Price report', 'misleading' => 'Misleading', 'prohibited' => 'Prohibited item', 'other' => 'Other'],
    'product_report_status' => ['open' => 'Reported', 'hidden' => 'Hidden', 'dismissed' => 'Dismissed'],
    'banner_status' => ['draft' => 'Draft', 'published' => 'Live', 'withdrawn' => 'Withdrawn'],
    'banner_placement' => ['home' => 'Home', 'category' => 'Category page'],
    'stock_movement_type' => ['reserve' => 'Reserve', 'release' => 'Release', 'commit' => 'Sale', 'adjust' => 'Adjustment'],
    'stock_level' => ['in_stock' => 'In stock', 'low' => 'Running low', 'out' => 'Sold out'],
    'catalog_notice' => [
        'product_hidden' => 'Tayser hid a product',
        'product_unhidden' => 'Tayser restored a product',
        'category_sale_mode_changed' => 'A category\'s way of selling changed',
        'bundle_auto_stopped' => 'A bundle stopped automatically',
        'bundle_resumed' => 'A bundle is active again',
        'import_finished' => 'Product import finished',
    ],
];
