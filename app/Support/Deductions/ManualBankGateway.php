<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Contracts\Deductions\BankGateway;
use App\Data\Deductions\DeductionSubmission;
use App\Exports\Deductions\DeductionFileExport;
use App\Models\DeductionBatch;
use App\Models\MerchantTransfer;
use App\Models\TransferAccount;
use Maatwebsite\Excel\Facades\Excel;

/**
 * The manual driver (R3.2 «الطريقة اليدوية»): the batch becomes an Excel deduction file on the
 * private disk for the bank to deduct from in its own system; results come back as a results file
 * or the officer's marks, and the bank's staff pay transfers by hand.
 */
final class ManualBankGateway implements BankGateway
{
    public function submit(DeductionBatch $batch): DeductionSubmission
    {
        $path = "deductions/{$batch->public_id}/{$batch->reference}.xlsx";
        Excel::store(new DeductionFileExport($batch), $path, 'local');

        return new DeductionSubmission($path);
    }

    public function pay(MerchantTransfer $transfer, TransferAccount $account, string $idempotencyKey): ?string
    {
        return null;
    }
}
