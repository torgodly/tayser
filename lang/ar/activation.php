<?php

declare(strict_types=1);

return [
    'refusals' => [
        'bank_not_partner' => 'مصرفك مش شريك في تيسير حالياً. تقدر تتصفح وتشري كاش، والتقسيط يتفعّل لما يصير مصرفك شريك.',
        'not_eligible' => 'حسابك مفعّل أو موقوف، وما يحتاجش طلب تفعيل جديد.',
        'request_already_open' => 'عندك طلب تفعيل قيد المراجعة. استنى رد المصرف.',
        'not_bank_customer' => 'الشخص مش زبون في المصرف، والطلب ما يقدرش يتفعّل. القرار الوحيد هو الرفض.',
        'name_mismatch' => 'التفعيل مقفول لين يطابق الاسم ملف المصرف. اطلب مستند أو ارفض الطلب.',
        'data_mismatch' => 'رقم الحساب لا يطابق ملف المصرف. اطلب مستند أو ارفض الطلب.',
        'joint_account_not_own_salary' => 'الحساب مشترك والمرتب لا يُحال باسم الزبون، فالتفعيل غير مسموح.',
        'wrong_step' => 'الطلب في مرحلة لا تسمح بهذا الإجراء. حدّث الصفحة.',
        'assigned_to_colleague' => 'الطلب مُسند لزميل. القرار لصاحب الإسناد، وتقدر تطلب نقله لك.',
        'officer_not_eligible' => 'الموظف المختار لا يقدر يراجع طلبات التفعيل في هذا المصرف.',
        'document_already_extended' => 'مهلة هذا المستند مُددت مرة، ولا يمكن تمديدها مرة ثانية.',
        'reopen_window_closed' => 'إعادة الفتح مسموحة خلال 7 أيام من الرفض فقط.',
        'customer_changed_bank' => 'قدّم العميل طلباً لدى مصرف آخر بعد هذا الرفض، فلا يمكن إعادة فتحه هنا.',
        'note_required' => 'اكتب السبب.',
        'invalid_document' => 'الملف لازم يكون PDF أو صورة JPG أو PNG، وحجمه أقل من 10 ميغابايت.',
    ],
    'enums' => [
        'activation_status' => [
            'submitted' => 'جديد',
            'under_review' => 'قيد المراجعة',
            'awaiting_document' => 'بانتظار مستند',
            'awaiting_customer' => 'بانتظار الزبون',
            'activated' => 'مفعّل',
            'rejected' => 'مرفوض',
        ],
        'match_outcome' => [
            'matched' => 'مطابق',
            'salary_mismatch' => 'فرق في المرتب',
            'name_mismatch' => 'الاسم لا يطابق',
            'data_mismatch' => 'الحساب لا يطابق',
            'joint_account' => 'حساب مشترك',
            'not_bank_customer' => 'ليس زبوناً في المصرف',
        ],
        'match_field' => [
            'name' => 'الاسم',
            'national_id' => 'رقم الهوية',
            'account_number' => 'رقم الحساب',
            'account_type' => 'نوع الحساب',
            'employer' => 'جهة العمل',
            'salary' => 'المرتب',
            'phone' => 'الهاتف',
        ],
        'field_match' => [
            'match' => 'مطابق',
            'mismatch' => 'مختلف',
            'missing' => 'غير موجود',
        ],
        'activation_rejection_reason' => [
            'data_mismatch' => 'البيانات لا تطابق ملف المصرف (الاسم أو الهوية أو الحساب)',
            'not_bank_customer' => 'ليس زبوناً في المصرف',
            'account_blocked' => 'الحساب موقوف أو عليه حجز',
            'salary_not_assigned' => 'المرتب لا يُحال على الحساب',
            'incomplete' => 'لم يكتمل: المستند المطلوب لم يصل',
            'other' => 'سبب آخر',
        ],
        'document_type' => [
            'identity_proof' => 'إثبات هوية (جواز أو بطاقة)',
            'salary_statement' => 'كشف مرتب آخر 3 أشهر',
            'employer_letter' => 'إفادة من جهة العمل',
            'salary_assignment_proof' => 'إثبات إحالة المرتب',
            'other' => 'مستند آخر',
        ],
        'document_request_status' => [
            'requested' => 'مطلوب',
            'uploaded' => 'وصل',
            'expired' => 'انتهت المهلة',
        ],
        'activation_alert' => [
            'assigned' => 'أُسند لك طلب تفعيل',
            'document_uploaded' => 'وصل مستند طلبته',
            'document_expired' => 'انتهت مهلة المستند',
            'overdue' => 'طلب تفعيل فاتت مهلته',
            'customer_responded' => 'الزبون رد على فرق المرتب',
        ],
    ],
];
