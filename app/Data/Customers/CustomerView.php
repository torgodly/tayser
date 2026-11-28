<?php

declare(strict_types=1);

namespace App\Data\Customers;

use App\Data\Governance\ActiveReveals;
use App\Data\Governance\SensitiveValue;
use App\Enums\Governance\SensitiveField;
use App\Models\Customer;
use App\Support\Money\Lyd;
use App\Support\Phone\LibyanPhone;

/**
 * A customer profile for bank and Tayser staff (B-3.1, A-2.1): explicit fields only, the phone
 * masked, the national ID and salary masked unless the viewer holds an open reveal window.
 */
final readonly class CustomerView
{
    public function __construct(
        public string $publicId,
        public string $name,
        public string $maskedPhone,
        public string $status,
        public ?string $bankName,
        public ?string $employer,
        public SensitiveValue $nationalId,
        public ?SensitiveValue $salary,
        public Lyd $monthlyLimit,
        public Lyd $availableToBuy,
        public ?string $activatedAt,
    ) {}

    public static function present(Customer $customer, ActiveReveals $reveals, Lyd $availableToBuy): self
    {
        $salary = $customer->bankSalary() ?? $customer->declaredSalary();

        return new self(
            publicId: $customer->public_id,
            name: $customer->name,
            maskedPhone: LibyanPhone::mask($customer->phone),
            status: $customer->status->getValue(),
            bankName: $customer->bank?->name,
            employer: $customer->employer,
            nationalId: $reveals->present($customer, SensitiveField::NationalId, $customer->national_id),
            salary: $salary === null ? null : $reveals->present($customer, SensitiveField::Salary, $salary),
            monthlyLimit: $customer->monthlyLimit(),
            availableToBuy: $availableToBuy,
            activatedAt: $customer->activated_at?->toIso8601String(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'public_id' => $this->publicId,
            'name' => $this->name,
            'phone' => $this->maskedPhone,
            'status' => $this->status,
            'bank' => $this->bankName,
            'employer' => $this->employer,
            'national_id' => $this->nationalId->toArray(),
            'salary' => $this->salary?->toArray(),
            'monthly_limit_amount' => $this->monthlyLimit->dirham(),
            'available_to_buy_amount' => $this->availableToBuy->dirham(),
            'activated_at' => $this->activatedAt,
        ];
    }
}
