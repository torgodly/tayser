<?php

declare(strict_types=1);

use App\Models\ActivationRequest;
use App\Models\BankCustomerRecord;
use App\Models\CapacityHold;
use App\Models\Customer;
use App\Models\DocumentRequest;
use App\Models\SalaryUpdate;

/**
 * Salary-derived and personal fields never leave a model by serialization (QA L5): presenters
 * choose what to show and mask it.
 */
it('hides salary-derived and personal attributes from serialization', function (string $model, array $fields): void {
    expect((new $model)->getHidden())->toContain(...$fields);
})->with([
    'customer' => [Customer::class, ['phone', 'national_id', 'account_number', 'declared_salary_amount', 'bank_salary_amount', 'available_amount', 'existing_deductions_amount', 'limit_ratio_bps']],
    'activation request' => [ActivationRequest::class, ['submitted_data', 'bank_record', 'approved_salary_amount', 'available_amount']],
    'salary update' => [SalaryUpdate::class, ['previous_salary_amount', 'new_salary_amount', 'confirmed_salary_amount', 'previous_available_amount', 'new_available_amount']],
    'bank customer record' => [BankCustomerRecord::class, ['name', 'phone', 'account_number', 'salary_amount', 'existing_deductions_amount']],
    'capacity hold' => [CapacityHold::class, ['monthly_amount']],
    'document request' => [DocumentRequest::class, ['file_path', 'file_name']],
]);
