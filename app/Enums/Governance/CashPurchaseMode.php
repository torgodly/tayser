<?php

declare(strict_types=1);

namespace App\Enums\Governance;

/**
 * The global cash-purchase switch: off, on for everyone, or only for merchants with cash enabled.
 */
enum CashPurchaseMode: string
{
    case Off = 'off';
    case All = 'all';
    case SelectedMerchants = 'selected_merchants';
}
