<?php

declare(strict_types=1);

return [
    'refusals' => [
        'already_registered' => 'رقم الهاتف أو الرقم الوطني مسجّل في تيسير.',
        'not_active' => 'الزبون غير مفعّل للتقسيط حالياً.',
        'purchase_blocked' => 'الشراء بالتقسيط موقوف لهذا الزبون.',
        'over_limit' => 'القسط الشهري أكبر من المتاح للزبون.',
        'deduction_running' => 'لا يمكن الإيقاف الآن: يوجد خصم جارٍ، انتظر نتيجته.',
        'salary_update_pending' => 'يوجد تحديث مرتب بانتظار المصرف.',
        'salary_unchanged' => 'المرتب الجديد هو نفس المرتب المعتمد.',
        'salary_update_decided' => 'تم البت في تحديث المرتب هذا.',
        'not_suspended' => 'الزبون غير موقوف.',
        'note_required' => 'اكتب السبب.',
        'holder_already_released' => 'تم تحرير هذا الحجز من المتاح، ولا يمكن حجزه مرة ثانية.',
        'no_active_hold' => 'لا يوجد حجز قائم لهذا الطلب لتعديله.',
    ],
    'sms' => [
        'activated' => 'تيسير: مرحباً :name، تم تفعيل التقسيط. المتاح الشهري لأقساطك :available.',
        'approved_on_bank_salary' => 'تيسير: :name، المصرف وافق على طلبك بمرتبه المسجّل لديه. المتاح الشهري :available. افتح التطبيق لتقبل أو تصحّح.',
        'rejected' => 'تيسير: :name، المصرف رفض طلب التفعيل. السبب: :reason. تقدر تصحّح بياناتك وتعيد الطلب.',
        'document_requested' => 'تيسير: :name، المصرف يطلب منك :document. ارفعه من التطبيق خلال 5 أيام.',
        'under_review' => 'تيسير: :name، طلب التفعيل رجع قيد المراجعة في المصرف.',
        'salary_update_confirmed' => 'تيسير: :name، المصرف اعتمد مرتبك الجديد. المتاح الشهري الآن :available.',
        'salary_update_rejected' => 'تيسير: :name، المصرف أبقى مرتبك السابق. المتاح لم يتغيّر.',
        'suspended' => 'تيسير: :name، المصرف أوقف الشراء بالتقسيط على حسابك. أقساطك القائمة تستمر.',
        'reinstated' => 'تيسير: :name، رجع الشراء بالتقسيط. المتاح الشهري :available.',
        'available_changed' => 'تيسير: :name، تحدّث المتاح الشهري لأقساطك إلى :available.',
    ],
    'enums' => [
        'customer_status' => [
            'registered' => 'مسجّل',
            'pending_activation' => 'قيد التفعيل',
            'active' => 'مفعّل',
            'rejected' => 'مرفوض',
            'suspended' => 'موقوف',
            'frozen' => 'مجمّد',
        ],
        'customer_suspension_reason' => [
            'account_hold' => 'حجز على الحساب (قرار رسمي يمنع الخصم)',
            'account_closed' => 'الحساب أُغلق في المصرف',
            'customer_request' => 'طلب الزبون',
            'fraud_suspected' => 'اشتباه احتيال',
            'other' => 'سبب آخر',
        ],
        'salary_update_source' => [
            'customer' => 'الزبون',
            'bank' => 'ملف المرتبات',
        ],
        'salary_update_status' => [
            'pending' => 'بانتظار المصرف',
            'confirmed' => 'معتمد',
            'rejected' => 'أُبقي السابق',
        ],
        'bank_account_type' => [
            'individual' => 'فردي',
            'joint' => 'مشترك',
        ],
    ],
];
