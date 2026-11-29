<?php

declare(strict_types=1);

namespace App\Enums\Fulfilment;

/**
 * Text messages of the Fulfilment domain: the driver's assignment (order, address, customer
 * phone; drivers have no app) and the customer's delivery updates. Texts live in
 * `lang/{ar,en}/fulfilment.php` under `sms.<value>` and never name the rate or merchant prices.
 */
enum FulfilmentMessage: string
{
    case DriverAssignment = 'driver_assignment';
    case WithDriver = 'with_driver';
    case DeliveryFailed = 'delivery_failed';
    case Rescheduled = 'rescheduled';
    case ReturnedToBranch = 'returned_to_branch';

    /**
     * @param  array<string, string>  $replace
     */
    public function text(array $replace = []): string
    {
        return (string) __('fulfilment.sms.'.$this->value, $replace);
    }
}
