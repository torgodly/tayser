<?php

declare(strict_types=1);

namespace App\Support\Activation;

use App\Contracts\Activation\BankCustomerDirectory;
use App\Models\Bank;
use App\Models\BankCustomerRecord;
use App\Models\Customer;

/**
 * Answers from the bank's stored customer file (`bank_customer_records`).
 */
final class StoredBankCustomerDirectory implements BankCustomerDirectory
{
    public function find(Bank $bank, string $nationalId): ?BankCustomerRecord
    {
        return $bank->customerRecords()->where('national_id_hash', Customer::hashNationalId($nationalId))->first();
    }
}
