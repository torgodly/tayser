<?php

declare(strict_types=1);

use App\Actions\Organizations\ChangeBranchStatus;
use App\Actions\Organizations\CreateBranch;
use App\Actions\Organizations\DeleteBranch;
use App\Actions\Organizations\ListBranches;
use App\Actions\Organizations\UpdateBranch;
use App\Contracts\Organizations\BranchOpenOrders;
use App\Data\Organizations\BranchDetails;
use App\Data\Organizations\WorkingHours;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Organizations\BranchAcceptanceMode;
use App\Enums\Organizations\BranchStatus;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\AuditEntry;
use App\Models\Branch;
use App\Models\Merchant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->merchant = Merchant::factory()->create();
    $this->branch = Branch::factory()->for($this->merchant)->create(['name' => 'فرع قرجي']);
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
});

function branchDetails(string $name = 'فرع الظهرة', bool $autoReply = false, ?string $reply = null): BranchDetails
{
    return new BranchDetails(
        $name, 'شارع الظهرة', 'طرابلس',
        new WorkingHours([0 => ['opens' => '09:00', 'closes' => '21:00'], 5 => null]),
        $autoReply, $reply, BranchAcceptanceMode::Auto, 12,
    );
}

it('lets the owner add a branch being set up, with hours and an after-hours auto-reply (MW-11.1)', function (): void {
    $branch = CreateBranch::run($this->owner, $this->merchant, branchDetails(autoReply: true, reply: 'نرد عليك صباحاً'));

    expect($branch->status)->toBe(BranchStatus::SettingUp)
        ->and($branch->working_hours[0])->toBe(['opens' => '09:00', 'closes' => '21:00'])
        ->and($branch->working_hours[5])->toBeNull()
        ->and($branch->after_hours_reply)->toBe('نرد عليك صباحاً')
        ->and($branch->acceptance_mode)->toBe(BranchAcceptanceMode::Auto)
        ->and(AuditEntry::query()->where('event', AuditEvent::BranchCreated->value)->count())->toBe(1);
});

it('validates hours and requires the reply text when the auto-reply is on', function (): void {
    expect(fn () => new WorkingHours([0 => ['opens' => '21:00', 'closes' => '09:00']]))->toThrow(InvalidArgumentException::class)
        ->and(fn () => new WorkingHours([7 => null]))->toThrow(InvalidArgumentException::class)
        ->and(fn () => CreateBranch::run($this->owner, $this->merchant, branchDetails(autoReply: true)))->toThrow(ValidationException::class);
});

it('lets a branch manager edit only their own branch, and only the owner add, close or remove branches', function (): void {
    $manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $sibling = Branch::factory()->for($this->merchant)->create();

    expect(UpdateBranch::run($manager, $this->branch, branchDetails('فرع قرجي الجديد'))->name)->toBe('فرع قرجي الجديد')
        ->and(fn () => UpdateBranch::run($manager, $sibling, branchDetails()))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => CreateBranch::run($manager, $this->merchant, branchDetails()))->toThrow(AuthorizationException::class)
        ->and(fn () => ChangeBranchStatus::run($manager, $this->branch, BranchStatus::Inactive))->toThrow(AuthorizationException::class)
        ->and(fn () => UpdateBranch::run(staffMember(MerchantRole::Seller, branch: $this->branch), $this->branch, branchDetails()))->toThrow(AuthorizationException::class)
        ->and(fn () => UpdateBranch::run(staffMember(MerchantRole::Owner), $this->branch, branchDetails()))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => CreateBranch::run(staffMember(BankRole::Manager), $this->merchant, branchDetails()))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});

it('cannot close a branch with open orders (MW-11.1)', function (): void {
    app()->instance(BranchOpenOrders::class, new class implements BranchOpenOrders
    {
        public function hasOpenOrders(Branch $branch): bool
        {
            return true;
        }
    });

    expect(fn () => ChangeBranchStatus::run($this->owner, $this->branch, BranchStatus::Inactive))->toThrow(OnboardingRefused::class, 'branch_has_open_orders')
        ->and($this->branch->refresh()->status)->toBe(BranchStatus::Active);
});

it('opens and closes a branch, audited', function (): void {
    ChangeBranchStatus::run($this->owner, $this->branch, BranchStatus::Inactive);

    expect($this->branch->refresh()->status)->toBe(BranchStatus::Inactive)
        ->and(AuditEntry::query()->where('event', AuditEvent::BranchStatusChanged->value)->sole()->properties['before'])->toBe(['status' => 'active']);
});

it('removes only a branch still being set up with nothing attached', function (): void {
    $fresh = CreateBranch::run($this->owner, $this->merchant, branchDetails());
    staffMember(MerchantRole::Seller, branch: $used = Branch::factory()->for($this->merchant)->settingUp()->create());

    DeleteBranch::run($this->owner, $fresh);

    expect(Branch::query()->whereKey($fresh->id)->exists())->toBeFalse()
        ->and(fn () => DeleteBranch::run($this->owner, $this->branch))->toThrow(OnboardingRefused::class, 'branch_in_use')
        ->and(fn () => DeleteBranch::run($this->owner, $used))->toThrow(OnboardingRefused::class, 'branch_in_use');
});

it('lists the store\'s branches; branch staff see only theirs; Tayser may look', function (): void {
    Branch::factory()->for($this->merchant)->create(['name' => 'فرع الظهرة']);
    $seller = staffMember(MerchantRole::Seller, branch: $this->branch);

    expect(ListBranches::run($this->owner, $this->merchant)->pluck('name')->all())->toBe(['فرع الظهرة', 'فرع قرجي'])
        ->and(ListBranches::run($seller, $this->merchant)->pluck('id')->all())->toBe([$this->branch->id])
        ->and(ListBranches::run(staffMember(TayserRole::Operations), $this->merchant))->toHaveCount(2)
        ->and(fn () => ListBranches::run(staffMember(MerchantRole::Owner), $this->merchant))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});
