<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Contracts\Deductions\BankGateway;
use App\Enums\Organizations\BankIntegrationMode;
use App\Models\Bank;

/**
 * Picks a bank's gateway by its integration mode (R3.2): the API driver for `api` banks, the Excel
 * driver for `manual` banks and as the fallback while a bank's API is down (GS7-05).
 */
final readonly class BankGateways
{
    public function __construct(private ManualBankGateway $manual, private SimulatedApiBankGateway $api) {}

    public function for(Bank $bank): BankGateway
    {
        return $bank->integration_mode === BankIntegrationMode::Api ? $this->api : $this->manual;
    }

    public function manual(): BankGateway
    {
        return $this->manual;
    }
}
