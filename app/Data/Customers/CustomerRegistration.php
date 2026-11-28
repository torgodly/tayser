<?php

declare(strict_types=1);

namespace App\Data\Customers;

use App\Data\Activation\ActivationSubmission;
use App\Support\Phone\LibyanPhone;
use InvalidArgumentException;

/**
 * A customer's sign-up in the app (GS2-01): name, phone and national ID.
 */
final readonly class CustomerRegistration
{
    public function __construct(public string $name, public string $phone, public string $nationalId)
    {
        if (trim($name) === '' || mb_strlen($name) > 120) {
            throw new InvalidArgumentException('A name of at most 120 characters is required.');
        }

        if (preg_match('/^\d{'.ActivationSubmission::NATIONAL_ID_DIGITS.'}$/', $nationalId) !== 1) {
            throw new InvalidArgumentException('The national ID has 12 digits.');
        }

        if (LibyanPhone::parse($phone) === null) {
            throw new InvalidArgumentException('The phone must be a Libyan mobile number.');
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', LibyanPhone::rule()],
            'national_id' => ['required', 'digits:'.ActivationSubmission::NATIONAL_ID_DIGITS],
        ];
    }
}
