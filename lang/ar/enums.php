<?php

declare(strict_types=1);

return [
    'product_status' => ['draft' => 'مسودة', 'published' => 'منشور', 'archived' => 'مؤرشف'],
    'bundle_status' => ['active' => 'نشطة', 'stopped' => 'متوقفة', 'auto_stopped' => 'توقفت تلقائياً'],
    'product_import_status' => ['processing' => 'جاري الاستيراد', 'completed' => 'تمت كلها', 'partial' => 'تمت جزئياً', 'failed' => 'لم يُستورد شيء'],
    'product_import_failure' => [
        'invalid_file' => 'الملف ليس Excel صالحاً',
        'columns_changed' => 'أعمدة الملف تغيّرت',
        'no_rows' => 'الملف فاضي',
        'all_rows_invalid' => 'كل الأسطر فيها أخطاء',
    ],
    'product_question_status' => ['unanswered' => 'بانتظار الرد', 'published' => 'منشور', 'hidden' => 'مخفي'],
    'product_report_type' => ['price' => 'بلاغ سعر', 'misleading' => 'وصف مضلل', 'prohibited' => 'منتج ممنوع', 'other' => 'أخرى'],
    'product_report_status' => ['open' => 'بلاغ', 'hidden' => 'مخفي', 'dismissed' => 'متجاهل'],
    'banner_status' => ['draft' => 'مسودة', 'published' => 'نشط', 'withdrawn' => 'موقوف'],
    'banner_placement' => ['home' => 'الرئيسية', 'category' => 'صفحة الفئة'],
    'stock_movement_type' => ['reserve' => 'حجز', 'release' => 'فك حجز', 'commit' => 'بيع', 'adjust' => 'تعديل'],
    'stock_level' => ['in_stock' => 'متوفر', 'low' => 'قارب على النفاد', 'out' => 'نفد'],
    'catalog_notice' => [
        'product_hidden' => 'أخفت تيسير منتجاً',
        'product_unhidden' => 'أعادت تيسير إظهار منتج',
        'category_sale_mode_changed' => 'تغيّرت طريقة البيع في فئة',
        'bundle_auto_stopped' => 'توقفت باقة تلقائياً',
        'bundle_resumed' => 'عادت باقة للعمل',
        'import_finished' => 'انتهى استيراد المنتجات',
    ],
];
