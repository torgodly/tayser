<?php

declare(strict_types=1);

namespace App\Enums\Deductions;

use App\Enums\Concerns\LabelledInCollections;

/**
 * How an installment was collected (B-5.0 «طريقة الخصم»): through the bank's API, an Excel file,
 * or paid in cash at a bank branch with a receipt (B-5.3 «مدفوع في الفرع»).
 */
enum DeductionMethod: string
{
    use LabelledInCollections;

    case Api = 'api';
    case File = 'file';
    case Branch = 'branch';
}
