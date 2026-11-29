<?php

declare(strict_types=1);

namespace App\Exceptions\Transfers;

use App\Enums\Transfers\TransferRefusalReason;
use App\Exceptions\DomainRefusal;

/**
 * A transfer-account step the rules refuse, with a stable reason code (GS9-02).
 */
final class TransferRefused extends DomainRefusal
{
    public function __construct(public readonly TransferRefusalReason $reason)
    {
        parent::__construct($reason->value);
    }

    public function userMessage(): string
    {
        return $this->reason->message();
    }

    public function field(): string
    {
        return 'transfer_account';
    }
}
