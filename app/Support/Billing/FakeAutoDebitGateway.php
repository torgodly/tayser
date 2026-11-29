<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Contracts\Billing\AutoDebitGateway;
use App\Data\Billing\AutoDebitInstruction;
use App\Data\Billing\AutoDebitResult;

/**
 * The stand-in bank for auto-debits (bound as a singleton until a bank integration exists): it takes
 * every debit with the reference `AD-<invoice reference>`, unless told to decline. It keeps the
 * instructions it received, so tests and the demo can see what was asked.
 */
final class FakeAutoDebitGateway implements AutoDebitGateway
{
    /** @var list<AutoDebitInstruction> */
    private array $instructions = [];

    private ?string $declineReason = null;

    public function debit(AutoDebitInstruction $instruction): AutoDebitResult
    {
        $this->instructions[] = $instruction;

        return $this->declineReason === null
            ? AutoDebitResult::taken('AD-'.$instruction->invoiceReference)
            : AutoDebitResult::declined($this->declineReason);
    }

    public function declineWith(string $reason): self
    {
        $this->declineReason = $reason;

        return $this;
    }

    /**
     * @return list<AutoDebitInstruction>
     */
    public function instructions(): array
    {
        return $this->instructions;
    }
}
