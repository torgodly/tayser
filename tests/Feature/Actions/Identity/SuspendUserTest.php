<?php

declare(strict_types=1);

use App\Actions\Identity\SuspendUser;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Identity\UserStatus;
use App\Exceptions\Identity\CannotSuspendSelf;
use App\Exceptions\Identity\LastAdministrator;
use App\Models\AuditEntry;
use App\Models\Branch;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

describe('handle', function (): void {
    it('suspends, records who and why, and ends the user\'s sessions', function (): void {
        config(['session.driver' => 'database']);
        $manager = staffMember(BankRole::Manager);
        $officer = staffMember(BankRole::ActivationOfficer, $manager->organization);
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $officer->id, 'payload' => '', 'last_activity' => time()]);

        SuspendUser::run($manager, $officer, 'Left the bank');

        $officer->refresh();
        $entry = AuditEntry::query()->where('event', AuditEvent::UserSuspended->value)->sole();
        expect($officer->status)->toBe(UserStatus::Suspended)
            ->and($officer->suspended_by_id)->toBe($manager->id)
            ->and($officer->suspension_reason)->toBe('Left the bank')
            ->and(DB::table('sessions')->where('user_id', $officer->id)->exists())->toBeFalse()
            ->and($entry->properties['reason'])->toBe('Left the bank')
            ->and($entry->properties['before'])->toBe(['status' => 'active'])
            ->and($entry->properties['after'])->toBe(['status' => 'suspended']);
    });

    it('lets one administrator suspend another while a second one remains', function (): void {
        $first = staffMember(TayserRole::GeneralManager);
        $second = staffMember(TayserRole::GeneralManager, $first->organization);

        expect(SuspendUser::run($first, $second, 'Rotation')->status)->toBe(UserStatus::Suspended);
    });

    it('never suspends the last active administrator, even in a race between two of them', function (): void {
        $first = staffMember(TayserRole::GeneralManager);
        $second = staffMember(TayserRole::GeneralManager, $first->organization);
        $staleSecond = User::query()->findOrFail($second->id);

        SuspendUser::run($first, $second, 'Rotation');

        // $staleSecond still looks active in memory, as in a concurrent request; the locked recount wins.
        expect(fn () => SuspendUser::run($staleSecond, $first, 'Counter-move'))->toThrow(LastAdministrator::class)
            ->and($first->refresh()->status)->toBe(UserStatus::Active);
    });

    it('does not let anyone suspend themselves', function (): void {
        $owner = staffMember(MerchantRole::Owner);

        expect(fn () => SuspendUser::run($owner, $owner, 'Me'))->toThrow(CannotSuspendSelf::class);
    });

    it('only lets administrators act, inside their organization and, for branch managers, their branch', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $branchA = Branch::factory()->for($owner->organization)->create();
        $branchB = Branch::factory()->for($owner->organization)->create();
        $managerA = staffMember(MerchantRole::BranchManager, branch: $branchA);
        $sellerA = staffMember(MerchantRole::Seller, branch: $branchA);
        $sellerB = staffMember(MerchantRole::Seller, branch: $branchB);
        $stranger = staffMember(MerchantRole::Seller);

        expect(fn () => SuspendUser::run($sellerA, $sellerB, 'x'))->toThrow(AuthorizationException::class)
            ->and(fn () => SuspendUser::run($managerA, $sellerB, 'x'))->toThrow(AuthorizationException::class)
            ->and(fn () => SuspendUser::run($managerA, $owner, 'x'))->toThrow(AuthorizationException::class)
            ->and(fn () => SuspendUser::run($owner, $stranger, 'x'))->toThrow(AuthorizationException::class)
            ->and(SuspendUser::run($managerA, $sellerA, 'x')->status)->toBe(UserStatus::Suspended);
    });

    it('never suspends the last bank manager, even when a system administrator acts (M8)', function (): void {
        $manager = staffMember(BankRole::Manager);
        $systemAdmin = staffMember(BankRole::SystemAdmin, $manager->organization);

        expect(fn () => SuspendUser::run($systemAdmin, $manager, 'Coup'))->toThrow(LastAdministrator::class);

        $secondManager = staffMember(BankRole::Manager, $manager->organization);
        expect(SuspendUser::run($systemAdmin, $manager, 'Rotation')->status)->toBe(UserStatus::Suspended)
            ->and(fn () => SuspendUser::run($systemAdmin, $secondManager, 'Coup'))->toThrow(LastAdministrator::class);
    });

    it('counts only owners as merchant administrators', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $branch = Branch::factory()->for($owner->organization)->create();
        staffMember(MerchantRole::BranchManager, branch: $branch);
        $coOwner = staffMember(MerchantRole::Owner, $owner->organization);

        SuspendUser::run($owner, $coOwner, 'Sold their share');

        expect(fn () => SuspendUser::run($coOwner->refresh(), $owner, 'x'))->toThrow(AuthorizationException::class);
    });

    it('retires the suspended user\'s open invitations and trusted browsers (H2)', function (): void {
        $manager = staffMember(BankRole::Manager);
        $invitation = Invitation::factory()->create([
            'organization_type' => 'bank',
            'organization_id' => $manager->organization_id,
            'user_id' => User::factory()->invited()->memberOf($manager->organization)->create()->id,
            'invited_by_id' => $manager->id,
        ]);
        $officer = staffMember(BankRole::CollectionOfficer, $manager->organization);
        trustedDeviceToken($officer);

        SuspendUser::run($manager, $invitation->user, 'Hire cancelled');
        SuspendUser::run($manager, $officer, 'Left');

        expect($invitation->refresh()->isUsable(now()))->toBeFalse()
            ->and($officer->trustedDevices()->count())->toBe(0);
    });
});
