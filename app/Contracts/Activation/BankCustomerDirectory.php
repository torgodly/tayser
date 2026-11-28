<?php

declare(strict_types=1);

namespace App\Contracts\Activation;

use App\Models\Bank;
use App\Models\BankCustomerRecord;

/**
 * Looks a person up in a bank's customer file by national ID. The stored file (synced by API banks,
 * imported by manual banks) answers today; a live API driver can replace it per bank.
 */
interface BankCustomerDirectory
{
    public function find(Bank $bank, string $nationalId): ?BankCustomerRecord;
}
