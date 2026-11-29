<?php

declare(strict_types=1);

return [
    'refusals' => [
        'wrong_step' => 'هذه الخطوة غير متاحة الآن. حدّث الصفحة.',
        'invalid_file' => 'الملف لا يُقرأ أو أعمدته تغيّرت. حمّل القالب وعبّه من جديد.',
        'results_missing' => ':count قسط بدون نتيجة بعد. علّمها أو ارفع ملفاً آخر.',
        'discrepancies_undecided' => ':count صف يحتاج قرارك قبل الاعتماد.',
        'decision_not_allowed' => 'هذا القرار غير متاح لهذا الصف.',
        'unknown_installment' => 'القسط :reference ليس في هذا الملف.',
        'month_has_open_batches' => 'لا يمكن إغلاق الشهر: :count ملف خصم غير معتمد بعد.',
        'month_has_pending_installments' => 'لا يمكن إغلاق الشهر: :count قسط قيد التنفيذ.',
        'month_already_closed' => 'هذا الشهر مغلق. التصحيح يتم بقيد تسوية.',
        'month_not_started' => 'هذا الشهر لم يبدأ بعد.',
        'receipt_required' => 'اكتب رقم الإيصال للقسط :reference.',
        'transfer_paused' => 'التحويل موقوف: :reason.',
        'reference_required' => 'اكتب مرجع التحويل من المصرف.',
        'flag_not_active' => 'هذا التنبيه لم يعد نشطاً.',
    ],
    'sms' => [
        'deduction_failed' => 'تيسير: :name، قسطك :amount لـ :store ما انخصمش. المصرف يعاود المحاولة يوم :date. بدون أي رسوم.',
        'installment_moved' => 'تيسير: :name، قسطك :amount لـ :store ما انخصمش هذا الشهر، وتنقّل لآخر خطتك بتاريخ :date. بدون أي رسوم.',
        'purchases_paused' => 'تيسير: :name، ثلاث أقساط ما انخصموش، فتوقف الشراء بالتقسيط مؤقتاً. تواصل مع مصرفك أو تيسير لتسويتها.',
        'purchases_resumed' => 'تيسير: :name، تقدر تشتري بالتقسيط من جديد.',
        'plan_completed' => 'تيسير: :name، دفعت آخر قسط لـ :store. خطتك اكتملت.',
    ],
    'enums' => [
        'installment_plan_status' => ['active' => 'نشطة', 'completed' => 'منتهية', 'cancelled' => 'ملغاة'],
        'installment_status' => [
            'scheduled' => 'مجدول', 'due' => 'قابل للخصم', 'pending_bank_confirmation' => 'بانتظار تأكيد المصرف',
            'deducted' => 'تم الخصم', 'retrying' => 'في إعادة المحاولة', 'failed' => 'فشل', 'moved_to_end' => 'نُقل لآخر الخطة',
            'transferred' => 'تم التحويل للتاجر',
        ],
        'deduction_batch_status' => [
            'draft' => 'مسودة', 'exported' => 'أُرسل للمصرف', 'results_imported' => 'قيد المطابقة',
            'reconciled' => 'مطابق', 'approved' => 'معتمد', 'closed' => 'مغلق',
        ],
        'merchant_transfer_status' => [
            'scheduled' => 'جاهز', 'paused' => 'موقوف', 'late' => 'متأخر', 'failed' => 'تعذّر',
            'sent' => 'مُرسل', 'received' => 'منفّذ',
        ],
        'deduction_result' => ['success' => 'نجح', 'failed' => 'فشل', 'partial_as_failed' => 'جزئي = فاشل'],
        'deduction_failure_reason' => [
            'insufficient_balance' => 'رصيد غير كافٍ', 'partial_deduction' => 'خصم جزئي',
            'salary_not_received' => 'المرتب لم ينزل', 'account_hold' => 'الحساب عليه حجز',
            'account_closed' => 'الحساب مقفول', 'other' => 'سبب آخر',
        ],
        'deduction_method' => ['api' => 'ربط آلي', 'file' => 'ملف Excel', 'branch' => 'مدفوع في الفرع'],
        'discrepancy_kind' => ['partial' => 'جزئي = فاشل', 'unknown' => 'غير معروف', 'duplicate' => 'مكرر', 'higher_amount' => 'مبلغ أعلى'],
        'discrepancy_decision' => ['record_failed' => 'اعتماد كفاشل', 'record_deducted' => 'اعتماد كمخصوم', 'exclude' => 'استبعاد الصف'],
        'risk_flag_type' => ['three_failures' => '3 فشل', 'salary_transfer' => 'نقل مرتب', 'fraud_suspected' => 'اشتباه احتيال'],
        'risk_flag_status' => ['active' => 'نشط', 'lift_requested' => 'بانتظار الموافقة الثانية', 'lifted' => 'مرفوع'],
    ],
];
