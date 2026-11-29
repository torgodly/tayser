<?php

declare(strict_types=1);

namespace App\Contracts\Deductions;

use App\Data\Deductions\DeductionSubmission;
use App\Exceptions\Deductions\BankIntegrationDown;
use App\Models\DeductionBatch;
use App\Models\MerchantTransfer;
use App\Models\TransferAccount;

/**
 * How Tayser exchanges deductions and transfers with one bank (ADR 0001 §9, R3.2). The manual
 * driver writes an Excel deduction file and lets the bank's staff report results and pay by hand;
 * the API driver sends the schedule and answers per installment, and pays transfers itself.
 */
interface BankGateway
{
    /**
     * Sends the batch's installments to the bank: the results the bank answered at once (API), or
     * the deduction file the bank works from and no results yet (manual).
     *
     * @throws BankIntegrationDown
     */
    public function submit(DeductionBatch $batch): DeductionSubmission;

    /**
     * Pays the transfer into the account: the bank's reference when it pays at once (API), or null
     * when the bank's staff pay it in their own system and confirm it with a reference (manual).
     * A live driver must time out and pass the idempotency key to the bank, which pays a key once
     * and answers a replayed key with the first payment's reference (wave 3 M2).
     *
     * @throws BankIntegrationDown
     */
    public function pay(MerchantTransfer $transfer, TransferAccount $account, string $idempotencyKey): ?string;
}
