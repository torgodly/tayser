<?php

declare(strict_types=1);

namespace App\Data\Activation;

use App\Enums\Customers\BankAccountType;
use App\Support\Money\Lyd;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * What the customer sends to activate installments (C-2.2 … C-2.4, GS2-02): identity, salary
 * account and employment, for the national ID the customer registered with. The snapshot is kept
 * on the request exactly as sent.
 */
final readonly class ActivationSubmission
{
    public const int NATIONAL_ID_DIGITS = 12;

    public function __construct(
        public string $bankCode,
        public string $name,
        public string $accountNumber,
        public BankAccountType $accountType,
        public string $employer,
        public ?string $sector,
        public Lyd $declaredSalary,
    ) {
        if (trim($name) === '' || mb_strlen($name) > 120 || trim($employer) === '' || mb_strlen($employer) > 160) {
            throw new InvalidArgumentException('A name and an employer are required.');
        }

        if (preg_match('/^\d{6,34}$/', $accountNumber) !== 1) {
            throw new InvalidArgumentException('The account number has 6 to 34 digits.');
        }

        if (! $declaredSalary->isGreaterThan(Lyd::zero())) {
            throw new InvalidArgumentException('The declared salary must be positive.');
        }
    }

    /**
     * Input rules for any edge that accepts a submission (mobile API, local simulator).
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'bank_code' => ['required', 'string', 'max:16'],
            'name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'regex:/^\d{6,34}$/'],
            'account_type' => ['required', Rule::enum(BankAccountType::class)],
            'employer' => ['required', 'string', 'max:160'],
            'sector' => ['nullable', 'string', 'max:80'],
            'declared_salary' => ['required', 'decimal:0,2', 'gt:0', 'max:1000000'],
        ];
    }

    /**
     * The snapshot stored (encrypted) on the activation request, with the registered national ID.
     *
     * @return array{bank_code: string, name: string, national_id: string, account_number: string, account_type: string, employer: string, sector: string|null, salary_amount: int}
     */
    public function toSnapshot(string $nationalId): array
    {
        return [
            'bank_code' => $this->bankCode,
            'name' => $this->name,
            'national_id' => $nationalId,
            'account_number' => $this->accountNumber,
            'account_type' => $this->accountType->value,
            'employer' => $this->employer,
            'sector' => $this->sector,
            'salary_amount' => $this->declaredSalary->dirham(),
        ];
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    public static function fromArray(array $stored): self
    {
        return new self(
            (string) $stored['bank_code'],
            (string) $stored['name'],
            (string) $stored['account_number'],
            BankAccountType::from((string) $stored['account_type']),
            (string) $stored['employer'],
            isset($stored['sector']) ? (string) $stored['sector'] : null,
            Lyd::ofDirham((int) $stored['salary_amount']),
        );
    }

    public function withDeclaredSalary(Lyd $salary): self
    {
        return new self($this->bankCode, $this->name, $this->accountNumber, $this->accountType, $this->employer, $this->sector, $salary);
    }
}
