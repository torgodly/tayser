<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Activation\ActivateCustomer;
use App\Actions\Activation\AssignActivationRequest;
use App\Actions\Activation\RequestActivationDocument;
use App\Actions\Activation\SubmitActivationRequest;
use App\Actions\Customers\RegisterCustomer;
use App\Data\Activation\ActivationSubmission;
use App\Data\Customers\CustomerRegistration;
use App\Enums\Activation\DocumentType;
use App\Enums\Customers\BankAccountType;
use App\Enums\Identity\BankRole;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\User;
use App\Support\Money\Lyd;
use Illuminate\Database\Seeder;

/**
 * Local demo customers of مصرف الجمهورية, driven through the real activation actions so every
 * B-2 match result appears: matched and activated (B-2.1 sample amounts 823.00, 957.00, 907.50),
 * a salary difference under review, a name mismatch, a non-customer and a document request.
 * Idempotent: a customer already registered is skipped.
 */
class CustomerDemoSeeder extends Seeder
{
    /** @var list<array{name: string, phone: string, national_id: string, account: string, declared: string, file: array<string, mixed>|null, step: string}> */
    private const array CUSTOMERS = [
        ['name' => 'نورا بن عامر', 'phone' => '+218925550101', 'national_id' => '205100001101', 'account' => '001200001101', 'declared' => '3100', 'file' => ['salary_amount' => 3_100_000, 'existing_deductions_amount' => 200_000], 'step' => 'activate'],
        ['name' => 'مريم الشريف', 'phone' => '+218925550102', 'national_id' => '205100001102', 'account' => '001200001102', 'declared' => '2900', 'file' => ['salary_amount' => 2_900_000], 'step' => 'activate'],
        ['name' => 'أحمد المصراتي', 'phone' => '+218925550103', 'national_id' => '205100001103', 'account' => '001200001103', 'declared' => '2750', 'file' => ['salary_amount' => 2_750_000], 'step' => 'activate'],
        ['name' => 'سالم الفيتوري', 'phone' => '+218925550104', 'national_id' => '205100001104', 'account' => '001200001104', 'declared' => '2600', 'file' => ['salary_amount' => 2_400_000], 'step' => 'review'],
        ['name' => 'يوسف بن علي', 'phone' => '+218925550105', 'national_id' => '205100001105', 'account' => '001200001105', 'declared' => '2400', 'file' => ['name' => 'يوسف علي الزوي', 'salary_amount' => 2_400_000], 'step' => 'submit'],
        ['name' => 'هالة الككلي', 'phone' => '+218925550106', 'national_id' => '205100001106', 'account' => '001200001106', 'declared' => '2200', 'file' => null, 'step' => 'submit'],
        ['name' => 'خالد الترهوني', 'phone' => '+218925550107', 'national_id' => '205100001107', 'account' => '001200001107', 'declared' => '3300', 'file' => ['salary_amount' => 3_300_000], 'step' => 'document'],
        ['name' => 'رحاب السويحلي', 'phone' => '+218925550108', 'national_id' => '205100001108', 'account' => '001200001108', 'declared' => '1800', 'file' => null, 'step' => 'register'],
        // The customers of the MW-3 orders examples (OrderDemoSeeder).
        ['name' => 'هدى الككلي', 'phone' => '+218923003318', 'national_id' => '205100001109', 'account' => '001200001109', 'declared' => '3200', 'file' => ['salary_amount' => 3_200_000], 'step' => 'activate'],
        ['name' => 'سالم الورفلي', 'phone' => '+218910005678', 'national_id' => '205100001110', 'account' => '001200001110', 'declared' => '3200', 'file' => ['salary_amount' => 3_200_000], 'step' => 'activate'],
        ['name' => 'أسامة العبيدي', 'phone' => '+218940002210', 'national_id' => '205100001111', 'account' => '001200001111', 'declared' => '3200', 'file' => ['salary_amount' => 3_200_000], 'step' => 'activate'],
        ['name' => 'مريم العريبي', 'phone' => '+218910003304', 'national_id' => '205100001112', 'account' => '001200001112', 'declared' => '3200', 'file' => ['salary_amount' => 3_200_000], 'step' => 'activate'],
        ['name' => 'خالد البرعصي', 'phone' => '+218920007781', 'national_id' => '205100001113', 'account' => '001200001113', 'declared' => '3200', 'file' => ['salary_amount' => 3_200_000], 'step' => 'activate'],
        ['name' => 'وليد الزوي', 'phone' => '+218910004417', 'national_id' => '205100001114', 'account' => '001200001114', 'declared' => '3200', 'file' => ['salary_amount' => 3_200_000], 'step' => 'activate'],
        ['name' => 'رحاب المقريف', 'phone' => '+218920005520', 'national_id' => '205100001115', 'account' => '001200001115', 'declared' => '3200', 'file' => ['salary_amount' => 3_200_000], 'step' => 'activate'],
    ];

    public function run(): void
    {
        $bank = Bank::query()->where('code', 'JMH')->firstOrFail();
        $officer = $bank->users()->holdingStaffRole([BankRole::ActivationOfficer])->firstOrFail();

        foreach (self::CUSTOMERS as $row) {
            if (Customer::query()->where('phone', $row['phone'])->exists()) {
                continue;
            }

            $customer = RegisterCustomer::run(new CustomerRegistration($row['name'], $row['phone'], $row['national_id']));
            $this->fileAtBank($bank, $customer, $row);

            if ($row['step'] !== 'register') {
                $this->advance($bank, $officer, $customer, $row);
            }
        }
    }

    /**
     * @param  array{name: string, phone: string, national_id: string, account: string, declared: string, file: array<string, mixed>|null, step: string}  $row
     */
    private function fileAtBank(Bank $bank, Customer $customer, array $row): void
    {
        if ($row['file'] === null) {
            return;
        }

        $bank->customerRecords()->updateOrCreate(['national_id_hash' => $customer->national_id_hash], [
            'name' => $row['name'],
            'account_number' => $row['account'],
            'account_type' => BankAccountType::Individual,
            'employer' => 'وزارة التعليم',
            'phone' => $row['phone'],
            'synced_at' => now(),
            ...$row['file'],
        ]);
    }

    /**
     * @param  array{name: string, phone: string, national_id: string, account: string, declared: string, file: array<string, mixed>|null, step: string}  $row
     */
    private function advance(Bank $bank, User $officer, Customer $customer, array $row): void
    {
        $submission = new ActivationSubmission($bank->code, $row['name'], $row['account'], BankAccountType::Individual, 'وزارة التعليم', 'public', Lyd::of($row['declared']));
        $request = SubmitActivationRequest::run($customer, $submission);

        if ($row['step'] === 'submit') {
            return;
        }

        $request = AssignActivationRequest::run($officer, $request);

        match ($row['step']) {
            'activate' => ActivateCustomer::run($officer, $request),
            'document' => RequestActivationDocument::run($officer, $request, DocumentType::SalaryStatement),
            default => $request,
        };
    }
}
