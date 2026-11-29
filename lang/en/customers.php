<?php

declare(strict_types=1);

return [
    'refusals' => [
        'already_registered' => 'This phone number or national ID is already registered with Tayser.',
        'not_active' => 'The customer is not active for installments right now.',
        'purchase_blocked' => 'Installment purchases are blocked for this customer.',
        'over_limit' => 'The monthly installment is more than the customer has available.',
        'deduction_running' => 'Cannot suspend now: a deduction is running. Wait for its result.',
        'salary_update_pending' => 'A salary update is already waiting for the bank.',
        'salary_unchanged' => 'The new salary is the same as the approved one.',
        'salary_update_decided' => 'This salary update was already decided.',
        'not_suspended' => 'The customer is not suspended.',
        'note_required' => 'Write the reason.',
        'holder_already_released' => 'This hold was already released and cannot be held again.',
        'no_active_hold' => 'There is no active hold to change for this order.',
    ],
    'sms' => [
        'activated' => 'Tayser: Welcome :name, installments are active. Your monthly available is :available.',
        'approved_on_bank_salary' => 'Tayser: :name, the bank approved you on the salary it has on file. Monthly available: :available. Open the app to accept or correct it.',
        'rejected' => 'Tayser: :name, the bank rejected your activation. Reason: :reason. You can correct your data and apply again.',
        'document_requested' => 'Tayser: :name, the bank asks for :document. Upload it in the app within 5 days.',
        'under_review' => 'Tayser: :name, your activation request is under review at the bank again.',
        'salary_update_confirmed' => 'Tayser: :name, the bank confirmed your new salary. Your monthly available is now :available.',
        'salary_update_rejected' => 'Tayser: :name, the bank kept your previous salary. Your available did not change.',
        'suspended' => 'Tayser: :name, the bank suspended installment purchases on your account. Existing installments continue.',
        'reinstated' => 'Tayser: :name, installment purchases are back. Monthly available: :available.',
        'available_changed' => 'Tayser: :name, your monthly available for installments is now :available.',
    ],
    'enums' => [
        'customer_status' => [
            'registered' => 'Registered',
            'pending_activation' => 'Pending activation',
            'active' => 'Active',
            'rejected' => 'Rejected',
            'suspended' => 'Suspended',
            'frozen' => 'Frozen',
        ],
        'customer_suspension_reason' => [
            'account_hold' => 'Hold on the account (an official order blocks deductions)',
            'account_closed' => 'The account was closed at the bank',
            'customer_request' => 'Customer request',
            'fraud_suspected' => 'Suspected fraud',
            'other' => 'Other reason',
        ],
        'salary_update_source' => [
            'customer' => 'Customer',
            'bank' => 'Salary file',
        ],
        'salary_update_status' => [
            'pending' => 'Waiting for the bank',
            'confirmed' => 'Confirmed',
            'rejected' => 'Previous kept',
        ],
        'bank_account_type' => [
            'individual' => 'Individual',
            'joint' => 'Joint',
        ],
    ],
];
