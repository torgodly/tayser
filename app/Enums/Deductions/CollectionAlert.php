<?php

declare(strict_types=1);

namespace App\Enums\Deductions;

/**
 * What staff are told about collection (database notifications, after commit): failed deductions
 * for the store (R4.5), a batch waiting for the bank, the bank's API being down (Tayser is asked
 * to consider manual mode, GS7-05), a closed month (B-5.4), a flagged customer (GS7-04), and the
 * store's transfer being paused or received (GS8-01, GS8-02).
 */
enum CollectionAlert: string
{
    case DeductionsFailed = 'deductions_failed';
    case BatchAwaitingResults = 'batch_awaiting_results';
    case IntegrationDown = 'integration_down';
    case MonthClosed = 'month_closed';
    case CustomerFlagged = 'customer_flagged';
    case TransferPaused = 'transfer_paused';
    case TransferReceived = 'transfer_received';
}
