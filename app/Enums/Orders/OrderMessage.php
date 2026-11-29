<?php

declare(strict_types=1);

namespace App\Enums\Orders;

/**
 * Text messages a customer receives about orders and in-store sales. Messages live in
 * `lang/{ar,en}/orders.php` under `sms.<value>` and never name the rate or merchant prices.
 */
enum OrderMessage: string
{
    case Accepted = 'accepted';
    case PartiallyAccepted = 'partially_accepted';
    case Rejected = 'rejected';
    case AutoRejected = 'auto_rejected';
    case Ready = 'ready';
    case OnHold = 'on_hold';
    case AwaitingActivation = 'awaiting_activation';
    case CheckoutCancelled = 'checkout_cancelled';
    case SaleLinkRequest = 'sale_link_request';
    case SaleCancelled = 'sale_cancelled';
    case SignupLink = 'signup_link';

    /**
     * @param  array<string, string>  $replace
     */
    public function text(array $replace = []): string
    {
        return (string) __('orders.sms.'.$this->value, $replace);
    }
}
