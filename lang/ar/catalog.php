<?php

declare(strict_types=1);

return [
    'refusals' => [
        'insufficient_stock' => 'الكمية المتاحة لا تكفي (المتاح :available).',
        'quantity_below_reserved' => 'لا يمكن أن تقل الكمية عن المحجوز للطلبات القائمة (:reserved).',
        'nothing_reserved' => 'لا توجد كمية محجوزة بهذا القدر.',
        'stock_reference_closed' => 'تم تحرير هذا الحجز أو بيعه، فاحجز من جديد بمرجع جديد.',
        'not_publishable' => 'المنتج لا يستوفي شروط النشر بعد.',
        'transition_not_allowed' => 'لا يمكن تنفيذ هذا الإجراء على حالته الحالية.',
        'large_price_change' => 'تغيّر السعر أكثر من 30%. أكّد التغيير للمتابعة.',
        'plan_months_not_offered' => 'مدد التقسيط المختارة يجب أن تكون من المدد التي يقدمها المتجر.',
        'price_missing_for_category' => 'أدخل السعر المطلوب لهذه الفئة.',
        'category_needs_a_payment_way' => 'الفئة تحتاج طريقة دفع واحدة على الأقل: التقسيط أو الكاش.',
        'product_not_visible' => 'المنتج غير متاح.',
        'already_hidden' => 'هذا العنصر مخفي بالفعل.',
        'not_hidden' => 'هذا المنتج غير مخفي.',
        'bundle_limit_reached' => 'وصلت إلى :max باقات نشطة. أوقف واحدة لتفعيل أخرى.',
        'bundle_items_invalid' => 'الباقة تضم من :min إلى :max من منتجات متجرك غير المؤرشفة، دون تكرار.',
        'bundle_item_sold_out' => 'أحد منتجات الباقة غير متاح أو نفد من المخزون.',
        'bundle_not_active' => 'الباقة متوقفة بالفعل.',
        'question_hidden' => 'هذا السؤال مخفي ولا يمكن الرد عليه.',
        'report_resolved' => 'تمت معالجة هذا البلاغ بالفعل.',
        'banner_not_publishable' => 'البانر يحتاج صورة وفترة عرض لم تنتهِ، ولا يكون منشوراً بالفعل.',
        'banner_target_invalid' => 'وجهة البانر غير متاحة.',
        'import_still_processing' => 'الاستيراد ما زال قيد المعالجة.',
        'last_variant' => 'هذا آخر خيار للمنتج. أضف خياراً آخر أو أرشف المنتج بدل حذفه.',
        'variant_has_reservations' => 'لا يمكن حذف هذا الخيار: عليه :reserved قطعة محجوزة لطلبات قائمة.',
        'variant_on_open_order' => 'لا يمكن حذف هذا الخيار وهو في طلب قائم. احذفه بعد اكتمال الطلب.',
    ],
    'import' => [
        'variant_sku_required' => 'المنتج له عدة خيارات: اكتب رمز الخيار (SKU) لتحديث كميته.',
        'large_price_change' => 'يتغيّر السعر أكثر من 30% (من :old إلى :new). ارفع الملف مرة أخرى مع تأكيد تغييرات الأسعار الكبيرة لتطبيقه.',
    ],
];
