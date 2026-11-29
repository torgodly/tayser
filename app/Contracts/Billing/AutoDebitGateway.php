<?php

declare(strict_types=1);

namespace App\Contracts\Billing;

use App\Data\Billing\AutoDebitInstruction;
use App\Data\Billing\AutoDebitResult;

/**
 * Asks the bank of a store's transfer account to take Tayser's invoice from the store's monthly
 * installment transfer (MW-7.2, GS8-05). Bound to FakeAutoDebitGateway until a bank integration
 * exists; a real driver must time out (engineering principles) and treat the invoice reference as
 * the idempotency key, so a retried instruction never debits twice.
 */
interface AutoDebitGateway
{
    public function debit(AutoDebitInstruction $instruction): AutoDebitResult;
}
