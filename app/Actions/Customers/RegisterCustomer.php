<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Data\Customers\CustomerRegistration;
use App\Enums\Customers\CustomerRefusalReason;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\Customer;
use App\Support\Phone\LibyanPhone;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Signs a customer up with their phone and national ID (GS2-01): they can browse right away and
 * apply for activation later. A phone or national ID can belong to one customer only.
 */
class RegisterCustomer
{
    use AsAction;

    public function handle(CustomerRegistration $registration): Customer
    {
        $phone = LibyanPhone::parse($registration->phone)?->formatE164() ?? $registration->phone;
        $hash = Customer::hashNationalId($registration->nationalId);

        if (Customer::query()->where('phone', $phone)->orWhere('national_id_hash', $hash)->exists()) {
            throw new CustomerActionRefused(CustomerRefusalReason::AlreadyRegistered);
        }

        $customer = new Customer(['name' => trim($registration->name), 'phone' => $phone]);
        $customer->forceFill(['national_id' => $registration->nationalId, 'national_id_hash' => $hash])->save();

        return $customer;
    }
}
