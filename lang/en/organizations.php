<?php

declare(strict_types=1);

return [
    'refusals' => [
        'phone_registered' => 'This number already belongs to a store or staff account. Sign in instead.',
        'cr_already_registered' => 'This commercial register is already linked to a store on Tayser.',
        'passport_expired' => 'The passport has expired. Upload a valid passport to continue.',
        'holder_mismatch' => 'The account holder\'s name does not match the commercial register.',
        'invalid_iban' => 'Enter a valid Libyan IBAN (LY followed by 23 digits).',
        'bank_not_partner' => 'Choose one of Tayser\'s partner banks.',
        'document_unreadable' => 'We could not read the photo. Retake it in good light, or type the details.',
        'invalid_document' => 'Upload a PDF, JPG or PNG file of up to 10 MB.',
        'wrong_step' => 'This step is not available for the application right now.',
        'incomplete' => 'Complete every step of the application first.',
        'consents_required' => 'Accept every consent to submit the application.',
        'note_required' => 'Write the reason.',
        'missing_items_required' => 'Choose at least one missing item.',
        'branch_has_open_orders' => 'This branch has open orders. Finish or move them before closing it.',
        'branch_in_use' => 'This branch is in use. Close it instead of removing it.',
        'merchant_not_active' => 'Only an active store can be suspended.',
        'merchant_not_suspended' => 'This store is not suspended.',
    ],
    // MW-0.5: the code is sent only after the agreement was opened.
    'onboarding' => [
        'agreement_unread' => 'Open and read the merchant agreement first, then confirm it with the code.',
    ],
    'sms' => [
        'submitted' => 'Tayser: we received your store application :reference. We will reply by :date.',
        'missing_info' => 'Tayser: your store application :reference needs: :items. Complete it from where you stopped.',
        'rejected' => 'Tayser: your store application :reference was not accepted. Reason: :reason. You can correct it and apply again.',
        'approved' => 'Tayser: your store application :reference was accepted at a rate of :rate. Confirm the agreement with a code to activate your store.',
        'activated' => 'Tayser: your store is active. Add your products and invite your team.',
    ],
    'merchant_sms' => [
        'suspended' => 'Tayser: :merchant is suspended from today and takes no new orders. Reason: :reason. Existing orders continue.',
        'reinstated' => 'Tayser: :merchant is active again and can take new orders.',
        'rate_changed' => 'Tayser: the Tayser rate for :merchant is now :rate, for new orders only.',
        'account_change_under_review' => 'Tayser: your new transfer account :account is under review. Transfers stay on the current account until it is confirmed.',
        'account_change_confirmed' => 'Tayser: your transfer account :account is confirmed. Future transfers go to it.',
        'account_change_rejected' => 'Tayser: your new transfer account was not accepted. Reason: :reason. Transfers stay on the current account.',
    ],
    'enums' => [
        'merchant_application_status' => [
            'draft' => 'Draft', 'submitted' => 'Under review', 'missing_info' => 'Missing items', 'rejected' => 'Rejected',
            'approved' => 'Accepted, awaiting agreement', 'activated' => 'Store active',
        ],
        'application_step' => [
            1 => 'Commercial register', 2 => 'Business details', 3 => 'Owner passport', 4 => 'Branches', 5 => 'Documents',
            6 => 'Transfer account', 7 => 'Sales settings', 8 => 'Review and submit',
        ],
        'application_document_type' => [
            'commercial_register' => 'Commercial register', 'trade_license' => 'Trade licence', 'owner_passport' => 'Owner passport',
            'lease' => 'Lease contract (or proof of the shop\'s address)', 'storefront_photo' => 'Photo of the shop front',
            'tax_certificate' => 'Tax certificate', 'other' => 'Another document',
        ],
        'application_consent' => [
            'terms' => 'I accept Tayser\'s terms for stores',
            'data_processing' => 'I agree to Tayser processing the store\'s and owner\'s data',
            'account_verification' => 'I agree to Tayser and the bank verifying the transfer account',
        ],
        'application_rejection_reason' => [
            'cr_mismatch' => 'The commercial register does not match (name or activity)',
            'activity_not_allowed' => 'This activity cannot sell on installments',
            'account_in_another_name' => 'The transfer account is in someone else\'s name',
            'other' => 'Another reason',
        ],
        'onboarding_alert' => [
            'application_submitted' => 'New store application',
            'application_resubmitted' => 'Store application completed',
            'ownership_review_needed' => 'Transfer account awaiting ownership check',
            'beneficiary_confirmation_needed' => 'Transfer account awaiting beneficiary confirmation',
            'account_change_confirmed' => 'Transfer account confirmed',
            'account_change_rejected' => 'Transfer account rejected',
            'merchant_suspended' => 'Store suspended',
            'merchant_reinstated' => 'Store reinstated',
            'rate_changed' => 'Tayser rate changed',
        ],
        'merchant_status' => ['pending_activation' => 'Pending activation', 'active' => 'Active', 'suspended' => 'Suspended'],
        'branch_status' => ['setting_up' => 'Setting up', 'active' => 'Active', 'inactive' => 'Closed'],
        'branch_acceptance_mode' => ['manual' => 'Manual, within the deadline', 'auto' => 'Automatic'],
    ],
];
