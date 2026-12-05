<?php

declare(strict_types=1);

namespace App\Enums\Fulfilment;

use App\Enums\Concerns\LabelledInFulfilment;

/**
 * Why a delivery attempt failed (MW-4.2 «تعذّر التوصيل · السبب»): ADR 0006 Fulfilment §6, of which the
 * merchant portal offers Figma's five (merchantChoices()). `other` needs a note. The reason is logged
 * and texted to the customer.
 */
enum DeliveryFailureReason: string
{
    use LabelledInFulfilment;

    case CustomerUnreachable = 'customer_unreachable';
    case CustomerAbsent = 'customer_absent';
    case WrongAddress = 'wrong_address';
    case CustomerRefused = 'customer_refused';
    case CustomerPostponed = 'customer_postponed';
    case VehicleIssue = 'vehicle_issue';
    case Other = 'other';

    /**
     * Figma's reasons (MW-4.2 «لماذا تعذّر التوصيل؟» 4159:62671), in its order.
     *
     * @return list<self>
     */
    public static function merchantChoices(): array
    {
        return [self::CustomerUnreachable, self::WrongAddress, self::CustomerPostponed, self::CustomerRefused, self::Other];
    }
}
