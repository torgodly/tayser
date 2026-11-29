<?php

declare(strict_types=1);

return [
    'refusals' => [
        'account_change_open' => 'An account change is already under review. Wait for it to finish.',
        'holder_mismatch' => 'The account must be in the store\'s name on the commercial register.',
        'same_account' => 'This is already the store\'s transfer account.',
        'invalid_iban' => 'Enter a valid Libyan IBAN (LY followed by 23 digits).',
        'bank_not_partner' => 'Choose one of Tayser\'s partner banks.',
        'wrong_step' => 'This step is not available for the request right now.',
        'note_required' => 'Write the reason.',
    ],
    'enums' => [
        'account_change_status' => [
            'pending_otp' => 'Awaiting the owner\'s code', 'tayser_review' => 'At Tayser',
            'bank_confirming' => 'At the bank', 'active' => 'Confirmed', 'rejected' => 'Rejected',
        ],
        'account_change_rejection_reason' => [
            'holder_mismatch' => 'The account is in someone else\'s name',
            'account_not_found' => 'The account was not found at the bank',
            'other' => 'Another reason',
        ],
        'transfer_pause_reason' => [
            'account_change_pending' => 'Account change under review',
            'no_confirmed_account' => 'No confirmed transfer account',
        ],
    ],
];
