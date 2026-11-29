<?php

declare(strict_types=1);

namespace App\Contracts\Customers;

/**
 * A text message to a customer, rendered in the current locale (NotifyCustomer sends it in Arabic).
 * Each domain keeps its own messages in its own enum and lang file.
 */
interface CustomerText
{
    /**
     * @param  array<string, string>  $replace
     */
    public function text(array $replace = []): string;
}
