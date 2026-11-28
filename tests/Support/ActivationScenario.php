<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\Activation\AssignActivationRequest;
use App\Actions\Activation\SubmitActivationRequest;
use App\Data\Activation\ActivationSubmission;
use App\Enums\Customers\BankAccountType;
use App\Enums\Identity\BankRole;
use App\Models\ActivationRequest;
use App\Models\Bank;
use App\Models\BankCustomerRecord;
use App\Models\Customer;
use App\Models\User;
use App\Support\Money\Lyd;

/**
 * Builds activation scenarios the way they happen: a customer registered in the app, the bank's
 * file about them, and a submission matched against it.
 */
final class ActivationScenario
{
    public const string NAME = 'سالم الورفلي';

    public const string ACCOUNT = '001200045521';

    public const string EMPLOYER = 'وزارة التعليم';

    /**
     * A registered customer and, unless `$onFile` is false, the bank's record of them (salary 2,400.00).
     *
     * @param  array<string, mixed>  $record
     */
    public static function customer(Bank $bank, array $record = [], bool $onFile = true): Customer
    {
        $customer = Customer::factory()->create(['name' => self::NAME]);

        if ($onFile) {
            BankCustomerRecord::factory()->for($bank)->create([
                'national_id_hash' => $customer->national_id_hash,
                'name' => self::NAME,
                'account_number' => self::ACCOUNT,
                'employer' => self::EMPLOYER,
                'salary_amount' => 2_400_000,
                'phone' => $customer->phone->formatE164(),
                ...$record,
            ]);
        }

        return $customer;
    }

    public static function submission(Bank $bank, string $salary = '2400', string $name = self::NAME, BankAccountType $type = BankAccountType::Individual): ActivationSubmission
    {
        return new ActivationSubmission($bank->code, $name, self::ACCOUNT, $type, self::EMPLOYER, 'public', Lyd::of($salary));
    }

    /**
     * A submitted request, matched against the bank's record.
     *
     * @param  array<string, mixed>  $record
     */
    public static function submitted(Bank $bank, array $record = [], string $salary = '2400'): ActivationRequest
    {
        return SubmitActivationRequest::run(self::customer($bank, $record), self::submission($bank, $salary));
    }

    /**
     * A submitted request claimed by the officer.
     *
     * @param  array<string, mixed>  $record
     */
    public static function inReview(User $officer, array $record = [], string $salary = '2400'): ActivationRequest
    {
        $bank = $officer->organization;
        assert($bank instanceof Bank);

        return AssignActivationRequest::run($officer, self::submitted($bank, $record, $salary));
    }

    public static function officer(?Bank $bank = null): User
    {
        return staffMember(BankRole::ActivationOfficer, $bank ?? Bank::factory()->create());
    }
}
