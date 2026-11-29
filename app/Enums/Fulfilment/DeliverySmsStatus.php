<?php

declare(strict_types=1);

namespace App\Enums\Fulfilment;

use App\Enums\Concerns\LabelledInFulfilment;

/**
 * Whether the assignment text reached the driver (MW-4.1 «تعذّر إرسال الرسالة للسائق»).
 */
enum DeliverySmsStatus: string
{
    use LabelledInFulfilment;

    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
}
