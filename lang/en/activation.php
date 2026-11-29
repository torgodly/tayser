<?php

declare(strict_types=1);

return [
    'refusals' => [
        'bank_not_partner' => 'Your bank is not a Tayser partner yet. You can browse and buy in cash; installments open once your bank joins.',
        'not_eligible' => 'Your account is already active or suspended and needs no new activation request.',
        'request_already_open' => 'You already have an activation request under review. Please wait for the bank.',
        'not_bank_customer' => 'This person is not a customer of the bank, so the request cannot be activated. It can only be rejected.',
        'name_mismatch' => 'Activation stays locked until the name matches the bank file. Request a document or reject.',
        'data_mismatch' => 'The account number does not match the bank file. Request a document or reject.',
        'joint_account_not_own_salary' => 'The account is joint and the salary is not paid in the customer\'s name, so activation is not allowed.',
        'wrong_step' => 'The request is at a step that does not allow this. Refresh the page.',
        'assigned_to_colleague' => 'The request is assigned to a colleague, who decides it. You can ask for it to be moved to you.',
        'officer_not_eligible' => 'The selected staff member cannot review activation requests at this bank.',
        'document_already_extended' => 'This document\'s deadline was already extended once.',
        'reopen_window_closed' => 'A rejection can only be reopened within 7 days.',
        'customer_changed_bank' => 'The customer has applied to another bank since this rejection, so it can no longer be reopened here.',
        'note_required' => 'Write the reason.',
        'invalid_document' => 'The file must be a PDF, JPG or PNG under 10 MB.',
    ],
    'enums' => [
        'activation_status' => [
            'submitted' => 'New',
            'under_review' => 'Under review',
            'awaiting_document' => 'Awaiting document',
            'awaiting_customer' => 'Awaiting customer',
            'activated' => 'Activated',
            'rejected' => 'Rejected',
        ],
        'match_outcome' => [
            'matched' => 'Matched',
            'salary_mismatch' => 'Salary difference',
            'name_mismatch' => 'Name does not match',
            'data_mismatch' => 'Account does not match',
            'joint_account' => 'Joint account',
            'not_bank_customer' => 'Not a bank customer',
        ],
        'match_field' => [
            'name' => 'Name',
            'national_id' => 'National ID',
            'account_number' => 'Account number',
            'account_type' => 'Account type',
            'employer' => 'Employer',
            'salary' => 'Salary',
            'phone' => 'Phone',
        ],
        'field_match' => [
            'match' => 'Matches',
            'mismatch' => 'Differs',
            'missing' => 'Not on file',
        ],
        'activation_rejection_reason' => [
            'data_mismatch' => 'Data does not match the bank file (name, ID or account)',
            'not_bank_customer' => 'Not a customer of the bank',
            'account_blocked' => 'Account suspended or under a hold',
            'salary_not_assigned' => 'Salary is not paid into the account',
            'incomplete' => 'Incomplete: the requested document never arrived',
            'other' => 'Other reason',
        ],
        'document_type' => [
            'identity_proof' => 'Proof of identity (passport or ID card)',
            'salary_statement' => 'Salary statement for the last 3 months',
            'employer_letter' => 'Letter from the employer',
            'salary_assignment_proof' => 'Proof of salary assignment',
            'other' => 'Other document',
        ],
        'document_request_status' => [
            'requested' => 'Requested',
            'uploaded' => 'Received',
            'expired' => 'Expired',
        ],
        'activation_alert' => [
            'assigned' => 'An activation request was assigned to you',
            'document_uploaded' => 'A document you requested arrived',
            'document_expired' => 'A document deadline passed',
            'overdue' => 'An activation request is past its deadline',
            'customer_responded' => 'The customer answered the salary difference',
        ],
    ],
];
