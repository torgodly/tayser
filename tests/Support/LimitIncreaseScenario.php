<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\LimitIncrease\ConsentToLimitIncrease;
use App\Actions\LimitIncrease\RequestLimitIncrease;
use App\Data\LimitIncrease\LimitIncreaseSubmission;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\LimitIncrease\LimitIncreaseReason;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Money\Lyd;
use Closure;

/**
 * The B-4.1 example as a fixture: a customer of a bank with a 3,000.00 salary at the base 33%
 * (990.00 a month), a store branch with its seller, the bank's activation officer and two managers.
 * Requests are made and consented through the real actions.
 */
final class LimitIncreaseScenario
{
    public Bank $bank;

    public Merchant $merchant;

    public Branch $branch;

    public User $seller;

    public User $owner;

    public Customer $customer;

    public User $officer;

    public User $manager;

    public User $secondManager;

    public function __construct()
    {
        $this->bank = Bank::factory()->create();
        $this->merchant = Merchant::factory()->create(['trade_name' => 'الريادة للإلكترونيات']);
        $this->branch = Branch::factory()->for($this->merchant)->create(['name' => 'فرع قرجي']);
        $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
        $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
        $this->customer = Customer::factory()->active($this->bank, 3_000_000)->create(['name' => 'سالم الورفلي']);
        $this->officer = staffMember(BankRole::ActivationOfficer, $this->bank);
        $this->manager = staffMember(BankRole::Manager, $this->bank);
        $this->secondManager = staffMember(BankRole::Manager, $this->bank);
    }

    public function submission(string $increase = '750', ?Customer $customer = null, LimitIncreaseReason $reason = LimitIncreaseReason::InstallmentAboveAvailable, ?string $note = null): LimitIncreaseSubmission
    {
        return new LimitIncreaseSubmission($customer ?? $this->customer, Lyd::of($increase), $reason, $note);
    }

    public function requested(string $increase = '750', ?User $by = null): LimitIncreaseRequest
    {
        return RequestLimitIncrease::run($by ?? $this->seller, $this->submission($increase));
    }

    public function atBank(string $increase = '750'): LimitIncreaseRequest
    {
        return ConsentToLimitIncrease::run($this->customer, $this->requested($increase));
    }

    public function customerPhone(): string
    {
        return $this->customer->phone->formatE164();
    }

    /**
     * An expectation that a closure was refused with the reason.
     *
     * @return Closure(LimitIncreaseRefused): mixed
     */
    public static function refused(LimitIncreaseRefusalReason $reason): Closure
    {
        return fn (LimitIncreaseRefused $refused) => expect($refused->reason)->toBe($reason);
    }
}
