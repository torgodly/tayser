<?php

declare(strict_types=1);

return [
    'refusals' => [
        'wrong_step' => 'This step is not available right now. Refresh the page.',
        'invalid_file' => 'The file cannot be read or its columns changed. Download the template and fill it in again.',
        'results_missing' => ':count installments still have no result. Mark them or upload another file.',
        'discrepancies_undecided' => ':count rows need your decision before approval.',
        'decision_not_allowed' => 'This decision is not available for this row.',
        'unknown_installment' => 'Installment :reference is not in this file.',
        'month_has_open_batches' => 'The month cannot close: :count deduction files are not approved yet.',
        'month_has_pending_installments' => 'The month cannot close: :count installments are still in progress.',
        'month_already_closed' => 'This month is already closed. Corrections need an adjustment entry.',
        'month_not_started' => 'This month has not started yet.',
        'receipt_required' => 'Enter the receipt number for installment :reference.',
        'transfer_paused' => 'The transfer is paused: :reason.',
        'reference_required' => 'Enter the bank\'s transfer reference.',
        'flag_not_active' => 'This flag is no longer active.',
        'retry_already_answered' => 'The bank already answered installment :reference in file :batch. Approve or correct that file first, then record this step.',
        'month_has_unsent_installments' => 'The month cannot close: :count installments were never sent to the bank. The next deduction run handles them.',
        'result_already_recorded' => 'Installment :reference already has a result. Correct it with a reason instead.',
        'correction_reason_required' => 'Write why the result is being corrected.',
        'no_row_matches_batch' => 'No row in this file matches file :batch: it may be another bank\'s or another month\'s, or a file already uploaded. Nothing was changed.',
    ],
    'sms' => [
        'deduction_failed' => 'Tayser: :name, your installment of :amount for :store was not deducted. The bank will try again on :date. There are no fees.',
        'installment_moved' => 'Tayser: :name, your installment of :amount for :store could not be deducted this month. It moved to the end of your plan, on :date. There are no fees.',
        'installment_postponed' => 'Tayser: :name, your installment of :amount for :store was not sent to your bank in time this month. Your plan moves one month later and this installment is now due on :date. There are no fees.',
        'purchases_paused' => 'Tayser: :name, three installments could not be deducted, so new installment purchases are paused. Contact your bank or Tayser to settle them.',
        'purchases_resumed' => 'Tayser: :name, you can buy on installments again.',
        'plan_completed' => 'Tayser: :name, you paid your last installment for :store. Your plan is complete.',
    ],
    'export' => [
        'installments' => [
            'title' => 'Installments', 'order' => 'Order', 'customer' => 'Customer', 'phone' => 'Phone', 'product' => 'Product',
            'sequence' => 'Installment', 'month' => 'Month', 'amount' => 'Amount', 'status' => 'Status', 'deducted_at' => 'Collected on',
        ],
        'transfers' => [
            'title' => 'Bank transfers', 'reference' => 'Transfer', 'month' => 'Deduction month', 'scheduled_on' => 'Transfer day',
            'amount' => 'Amount', 'count' => 'Installments', 'bank_reference' => 'Bank reference', 'status' => 'Status', 'received_at' => 'Received',
        ],
        'statement' => [
            'title' => 'Transfer statement', 'order' => 'Order', 'customer' => 'Customer', 'sequence' => 'Installment', 'month' => 'Month',
            'amount' => 'Amount', 'method' => 'Collected by', 'deducted_at' => 'Collected on',
        ],
    ],
    'enums' => [
        'installment_plan_status' => ['active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled'],
        'installment_status' => [
            'scheduled' => 'Scheduled', 'due' => 'Due', 'pending_bank_confirmation' => 'Awaiting bank confirmation',
            'deducted' => 'Deducted', 'retrying' => 'Retrying', 'failed' => 'Failed', 'moved_to_end' => 'Moved to the end of the plan',
            'transferred' => 'Transferred to the merchant',
        ],
        'deduction_batch_status' => [
            'draft' => 'Draft', 'exported' => 'Sent to the bank', 'results_imported' => 'Results received',
            'reconciled' => 'Reconciled', 'approved' => 'Approved', 'closed' => 'Closed',
        ],
        'merchant_transfer_status' => [
            'scheduled' => 'Ready', 'paused' => 'Paused', 'late' => 'Late', 'failed' => 'Could not be sent',
            'sent' => 'Sent', 'received' => 'Executed',
        ],
        'deduction_result' => ['success' => 'Deducted', 'failed' => 'Failed', 'partial_as_failed' => 'Partial (counted as failed)'],
        'deduction_failure_reason' => [
            'insufficient_balance' => 'Insufficient balance', 'partial_deduction' => 'Partial deduction',
            'salary_not_received' => 'Salary not received', 'account_hold' => 'Account on hold',
            'account_closed' => 'Account closed', 'other' => 'Another reason',
        ],
        'deduction_method' => ['api' => 'Automatic link', 'file' => 'Excel file', 'branch' => 'Paid at the branch'],
        'discrepancy_kind' => ['partial' => 'Partial = failed', 'unknown' => 'Unknown', 'duplicate' => 'Duplicate', 'higher_amount' => 'Higher amount'],
        'discrepancy_decision' => ['record_failed' => 'Approve as failed', 'record_deducted' => 'Approve as deducted', 'replace_result' => 'Replace the recorded result', 'exclude' => 'Exclude the row'],
        'risk_flag_type' => ['three_failures' => '3 failures', 'salary_transfer' => 'Salary moved', 'fraud_suspected' => 'Suspected fraud'],
        'risk_flag_status' => ['active' => 'Active', 'lift_requested' => 'Awaiting second approval', 'lifted' => 'Lifted'],
    ],
];
