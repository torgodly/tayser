<?php

declare(strict_types=1);

return [
    'refusals' => [
        'phone_registered' => 'هذا الرقم مرتبط بحساب متجر أو موظف. سجّل الدخول بدلاً من طلب جديد.',
        'cr_already_registered' => 'رقم السجل التجاري مرتبط بمتجر قائم في تيسير.',
        'passport_expired' => 'الجواز منتهي الصلاحية. ارفع جوازاً سارياً للمتابعة.',
        'holder_mismatch' => 'اسم صاحب الحساب لا يطابق السجل التجاري.',
        'invalid_iban' => 'أدخل رقم آيبان ليبي صحيح (LY ثم 23 رقماً).',
        'bank_not_partner' => 'اختر أحد المصارف الشريكة لتيسير.',
        'document_unreadable' => 'تعذّرت قراءة الصورة. أعد التصوير في إضاءة جيدة أو أدخل البيانات يدوياً.',
        'invalid_document' => 'ارفع ملف PDF أو JPG أو PNG لا يتجاوز 10 ميغابايت.',
        'wrong_step' => 'هذه الخطوة غير متاحة للطلب الآن.',
        'incomplete' => 'أكمل كل خطوات الطلب أولاً.',
        'consents_required' => 'وافق على كل الموافقات لإرسال الطلب.',
        'note_required' => 'اكتب السبب.',
        'missing_items_required' => 'اختر نقصاً واحداً على الأقل.',
        'branch_has_open_orders' => 'في الفرع طلبات مفتوحة. أنهِها أو حوّلها قبل إيقافه.',
        'branch_in_use' => 'الفرع مستخدم. أوقفه بدلاً من حذفه.',
        'merchant_not_active' => 'لا يُوقف إلا متجر نشط.',
        'merchant_not_suspended' => 'المتجر غير موقوف.',
    ],
    // MW-0.5: the code is sent only after the agreement was opened.
    'onboarding' => [
        'agreement_unread' => 'افتح اتفاقية التاجر واقرأها أولاً، ثم أكّدها بالرمز.',
    ],
    'sms' => [
        'submitted' => 'تيسير: وصلنا طلب انضمام متجرك :reference. نرد عليك قبل :date.',
        'missing_info' => 'تيسير: طلب انضمام متجرك :reference ينقصه: :items. أكمله من حيث توقفت.',
        'rejected' => 'تيسير: لم يُقبل طلب انضمام متجرك :reference. السبب: :reason. يمكنك التصحيح وإعادة التقديم.',
        'approved' => 'تيسير: تم قبول طلب متجرك :reference بنسبة :rate. أكّد الاتفاقية بالرمز ليتفعّل متجرك.',
        'activated' => 'تيسير: متجرك مفعّل. أضف منتجاتك وادعُ فريقك.',
    ],
    'merchant_sms' => [
        'suspended' => 'تيسير: تم إيقاف :merchant مؤقتاً من اليوم ولا يستقبل طلبات جديدة. السبب: :reason. الطلبات القائمة تكمل.',
        'reinstated' => 'تيسير: عاد :merchant نشطاً ويستقبل الطلبات الجديدة.',
        'rate_changed' => 'تيسير: نسبة تيسير لـ:merchant أصبحت :rate، على الطلبات الجديدة فقط.',
        'account_change_under_review' => 'تيسير: حساب التحويل الجديد :account قيد المراجعة. التحويلات تبقى على الحساب الحالي حتى التأكيد.',
        'account_change_confirmed' => 'تيسير: تم تأكيد حساب التحويل :account. التحويلات القادمة تصل إليه.',
        'account_change_rejected' => 'تيسير: لم يُقبل حساب التحويل الجديد. السبب: :reason. التحويلات تبقى على الحساب الحالي.',
    ],
    'enums' => [
        'merchant_application_status' => [
            'draft' => 'مسودة', 'submitted' => 'قيد المراجعة', 'missing_info' => 'نواقص', 'rejected' => 'مرفوض',
            'approved' => 'تم قبول طلبك', 'activated' => 'المتجر مفعّل',
        ],
        'application_step' => [
            1 => 'السجل التجاري', 2 => 'بيانات النشاط', 3 => 'جواز المالك', 4 => 'الفروع', 5 => 'المستندات',
            6 => 'حساب التحويل', 7 => 'إعدادات البيع', 8 => 'المراجعة والإرسال',
        ],
        'application_document_type' => [
            'commercial_register' => 'السجل التجاري', 'trade_license' => 'الرخصة التجارية', 'owner_passport' => 'جواز المالك',
            'lease' => 'عقد الإيجار (أو ما يثبت مقر المحل)', 'storefront_photo' => 'صورة واجهة المحل',
            'tax_certificate' => 'شهادة الضريبة', 'other' => 'مستند آخر',
        ],
        'application_consent' => [
            'terms' => 'أوافق على شروط تيسير للمتاجر',
            'data_processing' => 'أوافق على معالجة تيسير لبيانات المتجر والمالك',
            'account_verification' => 'أوافق على تحقق تيسير والمصرف من حساب التحويل',
        ],
        'application_rejection_reason' => [
            'cr_mismatch' => 'السجل التجاري لا يطابق (الاسم أو النشاط مختلف)',
            'activity_not_allowed' => 'نشاط غير مسموح بالتقسيط',
            'account_in_another_name' => 'حساب التحويل باسم شخص آخر',
            'other' => 'سبب آخر',
        ],
        'onboarding_alert' => [
            'application_submitted' => 'طلب انضمام جديد',
            'application_resubmitted' => 'اكتملت نواقص طلب انضمام',
            'ownership_review_needed' => 'حساب تحويل بانتظار تحقق الملكية',
            'beneficiary_confirmation_needed' => 'حساب تحويل بانتظار تأكيد المستفيد',
            'account_change_confirmed' => 'تم تأكيد حساب التحويل',
            'account_change_rejected' => 'رُفض حساب التحويل',
            'merchant_suspended' => 'تم إيقاف المتجر',
            'merchant_reinstated' => 'عاد المتجر نشطاً',
            'rate_changed' => 'تغيّرت نسبة تيسير',
        ],
        'merchant_status' => ['pending_activation' => 'قيد التفعيل', 'active' => 'مفعّل', 'suspended' => 'موقوف مؤقتاً'],
        'branch_status' => ['setting_up' => 'قيد التجهيز', 'active' => 'نشط', 'inactive' => 'موقوف'],
        'branch_acceptance_mode' => ['manual' => 'يدوي بمهلة', 'auto' => 'تلقائي'],
    ],
];
