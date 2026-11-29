<?php

declare(strict_types=1);

return [
    'refusals' => [
        'account_change_open' => 'يوجد تغيير حساب قيد المراجعة. انتظر حتى ينتهي.',
        'holder_mismatch' => 'يجب أن يكون الحساب باسم المتجر في السجل التجاري.',
        'same_account' => 'هذا هو حساب التحويل الحالي للمتجر.',
        'invalid_iban' => 'أدخل رقم آيبان ليبي صحيح (LY ثم 23 رقماً).',
        'bank_not_partner' => 'اختر أحد المصارف الشريكة لتيسير.',
        'wrong_step' => 'هذه الخطوة غير متاحة للطلب الآن.',
        'note_required' => 'اكتب السبب.',
    ],
    'enums' => [
        'account_change_status' => [
            'pending_otp' => 'بانتظار رمز المالك', 'tayser_review' => 'عند تيسير',
            'bank_confirming' => 'عند المصرف', 'active' => 'مؤكد', 'rejected' => 'مرفوض',
        ],
        'account_change_rejection_reason' => [
            'holder_mismatch' => 'الحساب باسم شخص آخر',
            'account_not_found' => 'الحساب غير موجود في المصرف',
            'other' => 'سبب آخر',
        ],
        'transfer_pause_reason' => [
            'account_change_pending' => 'الحساب قيد التغيير',
            'no_confirmed_account' => 'لا يوجد حساب تحويل مؤكد',
        ],
    ],
];
