<?php

declare(strict_types=1);

use App\Actions\Navigation\CountShellBadges;
use App\Enums\Customers\SalaryUpdateStatus;
use App\Enums\Deductions\DeductionResult;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\Portal;
use App\Enums\Identity\TayserRole;
use App\Models\AccountChangeRequest;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\DeductionDiscrepancy;
use App\Models\Invitation;
use App\Models\LimitIncreaseRequest;
use App\Models\MerchantApplication;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\RiskFlag;
use App\Models\SalaryUpdate;
use App\Models\TayserOrganization;
use App\States\Deductions\Closed;
use App\States\Deductions\Exported;
use App\States\Deductions\ResultsImported;

it('counts a merchant\'s limit requests per branch and unanswered product questions per merchant', function (): void {
    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->for($branch->merchant)->create();
    LimitIncreaseRequest::factory()->count(2)->create(['merchant_id' => $branch->merchant_id, 'branch_id' => $branch->id]);
    LimitIncreaseRequest::factory()->create(['merchant_id' => $branch->merchant_id, 'branch_id' => $otherBranch->id]);
    LimitIncreaseRequest::factory()->withdrawn()->create(['merchant_id' => $branch->merchant_id, 'branch_id' => $branch->id]);
    LimitIncreaseRequest::factory()->create();
    $product = Product::factory()->create(['merchant_id' => $branch->merchant_id]);
    ProductQuestion::factory()->count(2)->for($product)->create();
    ProductQuestion::factory()->for($product)->answered()->create();
    ProductQuestion::factory()->create();

    $owner = CountShellBadges::run(staffMember(MerchantRole::Owner, $branch->merchant), Portal::Merchant);
    $manager = CountShellBadges::run(staffMember(MerchantRole::BranchManager, branch: $branch), Portal::Merchant);

    expect($owner['items'])->toMatchArray(['limit_requests' => 3, 'conversations' => 2])
        ->and($manager['items'])->toMatchArray(['limit_requests' => 2, 'conversations' => 2]);
});

it('counts every bank sidebar badge for the user\'s bank only', function (): void {
    $bank = Bank::factory()->create();
    $other = Bank::factory()->create();
    $customer = Customer::factory()->active()->create(['bank_id' => $bank->id]);

    ApprovalRequest::factory()->create(['organization_type' => 'bank', 'organization_id' => $bank->id, 'requested_by_id' => staffMember(BankRole::CollectionOfficer, $bank)->id]);
    LimitIncreaseRequest::factory()->atBank()->create(['bank_id' => $bank->id]);
    LimitIncreaseRequest::factory()->create(['bank_id' => $bank->id]);
    LimitIncreaseRequest::factory()->atBank()->create(['bank_id' => $other->id]);
    RiskFlag::factory()->for($customer)->create();
    RiskFlag::factory()->for($customer)->lifted()->create();
    RiskFlag::factory()->create();
    SalaryUpdate::factory()->for($customer)->create();
    SalaryUpdate::factory()->for($customer)->create(['status' => SalaryUpdateStatus::Confirmed]);
    DeductionBatch::factory()->for($bank)->create(['status' => Exported::class]);
    DeductionBatch::factory()->for($other)->create(['status' => Exported::class]);
    $working = DeductionBatch::factory()->for($bank)->create(['status' => ResultsImported::class, 'attempt_no' => 2]);
    $closed = DeductionBatch::factory()->for($bank)->create(['status' => Closed::class, 'month' => now()->subMonth()->startOfMonth()->toDateString()]);
    DeductionAttempt::factory()->for($working, 'batch')->count(2)->create(['result' => DeductionResult::Failed]);
    DeductionAttempt::factory()->for($working, 'batch')->create(['result' => DeductionResult::Success]);
    DeductionAttempt::factory()->for($closed, 'batch')->create(['result' => DeductionResult::Failed]);
    AccountChangeRequest::factory()->atBank()->create(['bank_id' => $bank->id]);
    AccountChangeRequest::factory()->atBank()->create(['bank_id' => $other->id]);

    $manager = CountShellBadges::run(staffMember(BankRole::Manager, $bank), Portal::Bank);
    $collection = CountShellBadges::run(staffMember(BankRole::CollectionOfficer, $bank), Portal::Bank);

    expect($manager['items'])->toMatchArray([
        'tasks' => 1, 'activations' => 0, 'limit_requests' => 1, 'risk' => 2,
        'deduction_files' => 1, 'failed_deductions' => 2, 'account_changes' => 1,
    ])
        ->and($collection['items'])->not->toHaveKeys(['activations', 'limit_requests', 'risk'])
        ->and($collection['items'])->toMatchArray(['deduction_files' => 1, 'failed_deductions' => 2, 'account_changes' => 1])
        ->and($collection['needs_action'])->toBe(5);
});

it('counts the admin badges by permission and names the late bank', function (): void {
    $tayser = TayserOrganization::query()->first() ?? TayserOrganization::factory()->create();
    $late = Bank::factory()->create(['name' => 'مصرف الوحدة']);
    DeductionBatch::factory()->for($late)->create(['status' => Exported::class, 'integration_down_at' => now()]);
    DeductionBatch::factory()->create(['status' => Closed::class, 'integration_down_at' => now()]);
    MerchantApplication::factory()->submitted()->create();
    MerchantApplication::factory()->create();
    DeductionDiscrepancy::factory()->count(2)->create();
    RiskFlag::factory()->create();
    RiskFlag::factory()->lifted()->create();
    Invitation::factory()->create(['organization_type' => 'tayser', 'organization_id' => $tayser->id, 'role' => TayserRole::Support->roleName()]);
    Invitation::factory()->expired()->create(['organization_type' => 'tayser', 'organization_id' => $tayser->id, 'role' => TayserRole::Support->roleName()]);

    $manager = CountShellBadges::run(staffMember(TayserRole::GeneralManager, $tayser), Portal::Admin);
    $support = CountShellBadges::run(staffMember(TayserRole::Support, $tayser), Portal::Admin);

    expect($manager['items'])->toMatchArray(['merchants' => 1, 'banks' => 1, 'finance' => 2, 'risk' => 1, 'settings' => 1])
        ->and($manager['needs_action'])->toBe(array_sum($manager['items']) - 1)
        ->and($manager['late_bank'])->toBe('مصرف الوحدة')
        ->and($support['late_bank'])->toBeNull();
});

it('serialises an empty count map as a JSON object', function (): void {
    $counts = CountShellBadges::run(staffMember(TayserRole::Content), Portal::Admin);

    expect(json_encode($counts['items']))->toBe('{}');
});
