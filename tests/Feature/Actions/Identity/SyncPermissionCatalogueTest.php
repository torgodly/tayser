<?php

declare(strict_types=1);

use App\Actions\Identity\SyncPermissionCatalogue;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\Portal;
use App\Enums\Identity\TayserRole;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

describe('handle', function (): void {
    it('creates every permission and every role with exactly its permissions, idempotently', function (): void {
        SyncPermissionCatalogue::run();
        SyncPermissionCatalogue::run();

        $catalogue = collect(Portal::cases())->flatMap(fn (Portal $portal): array => $portal->permissions());

        expect(Permission::query()->count())->toBe($catalogue->count())
            ->and(Role::query()->count())->toBe(13)
            ->and(Role::query()->whereNotNull('team_id')->exists())->toBeFalse();

        foreach (Portal::cases() as $portal) {
            foreach ($portal->roles() as $role) {
                expect(Role::findByName($role->roleName())->permissions->pluck('name')->sort()->values()->all())
                    ->toBe(collect($role->permissions())->map(fn ($permission) => $permission->value)->sort()->values()->all());
            }
        }
    });

    it('scopes every assignment to the user\'s own organization, whatever the global team is', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $otherMerchant = Merchant::factory()->create();
        setPermissionsTeamId($otherMerchant->id);

        expect(DB::table('model_has_roles')->where('model_id', $owner->id)->value('team_id'))->toBe($owner->organization_id)
            ->and(User::query()->findOrFail($owner->id)->hasPermissionTo(MerchantPermission::FinanceView))->toBeTrue()
            ->and(User::query()->with('roles')->whereKey($owner->id)->sole()->staffRole())->toBe(MerchantRole::Owner);
    });

    it('never lets a role travel to another portal', function (): void {
        $owner = staffMember(MerchantRole::Owner);

        expect(fn () => $owner->assignStaffRole(BankRole::Manager))->toThrow(InvalidArgumentException::class);
    });

    it('finds administrators by permission inside their own organization only', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        staffMember(MerchantRole::Seller, $owner->organization);
        staffMember(MerchantRole::Owner);

        expect($owner->organization->users()->holdingPermission(MerchantPermission::UsersManage)->pluck('id')->all())
            ->toBe([$owner->id]);
    });
});

describe('catalogue', function (): void {
    it('prefixes every permission with its portal and never repeats one', function (): void {
        foreach (Portal::cases() as $portal) {
            foreach ($portal->permissions() as $permission) {
                expect($permission->value)->toStartWith("{$portal->value}.");
            }

            foreach ($portal->roles() as $role) {
                expect($role->portal())->toBe($portal)
                    ->and(collect($role->permissions())->every(fn ($permission): bool => in_array($permission, $portal->permissions(), true)))->toBeTrue();
            }
        }
    });

    it('gives Tayser no customer or limit decision (ADR 0003 §6) and merchants no reveal', function (): void {
        $decisions = collect(AdminPermission::cases())->filter(fn (AdminPermission $permission): bool => preg_match('/activation|limits?\.|customers\.(approve|reject)/', $permission->value) === 1);

        expect($decisions)->toBeEmpty()
            ->and(Portal::Merchant->revealPermission())->toBeNull()
            ->and(collect(MerchantPermission::cases())->filter(fn ($p): bool => str_contains($p->value, 'reveal')))->toBeEmpty();
    });

    it('keeps finance owner-only and hides money from sellers', function (): void {
        expect(MerchantRole::BranchManager->permissions())->not->toContain(MerchantPermission::FinanceView)
            ->and(MerchantRole::Seller->permissions())->not->toContain(MerchantPermission::OrdersViewFinancials)
            ->and(MerchantRole::Owner->permissions())->toContain(MerchantPermission::TransferAccountManage);
    });

    it('splits maker and checker on the reference approvals', function (): void {
        expect(TayserRole::Operations->permissions())->toContain(AdminPermission::CashSwitchPropose)
            ->not->toContain(AdminPermission::CashSwitchApprove)
            ->and(TayserRole::Finance->permissions())->toContain(AdminPermission::DunningPropose)
            ->not->toContain(AdminPermission::DunningApprove)
            ->and(TayserRole::GeneralManager->permissions())->toContain(AdminPermission::CashSwitchApprove, AdminPermission::DunningApprove, AdminPermission::CashEmergencyStop)
            ->and(BankRole::ActivationOfficer->permissions())->not->toContain(BankPermission::LimitsDecideAboveOfficer)
            ->and(BankRole::Manager->permissions())->toContain(BankPermission::LimitsDecideAboveOfficer);
    });
});
