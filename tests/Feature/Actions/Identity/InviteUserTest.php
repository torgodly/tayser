<?php

declare(strict_types=1);

use App\Actions\Identity\InviteUser;
use App\Data\Identity\IssuedInvitation;
use App\Data\Identity\StaffInvitation;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\Portal;
use App\Enums\Identity\TayserRole;
use App\Enums\Identity\UserStatus;
use App\Exceptions\Identity\InvitationNotAllowed;
use App\Models\AuditEntry;
use App\Models\Branch;
use App\Models\Invitation;
use App\Models\User;
use App\Support\Phone\LibyanPhone;
use Illuminate\Auth\Access\AuthorizationException;

$invitation = fn (MerchantRole|BankRole|TayserRole $role, ?Branch $branch = null, string $phone = '0921112233'): StaffInvitation => new StaffInvitation('Nabil', LibyanPhone::parse($phone), $role, $branch);

describe('handle', function () use ($invitation): void {
    it('creates an invited user and a 7-day single-use link, and texts it', function () use ($invitation): void {
        $this->freezeSecond();
        $owner = staffMember(MerchantRole::Owner);
        $branch = Branch::factory()->for($owner->organization)->create();

        $issued = InviteUser::run($owner, $invitation(MerchantRole::Seller, $branch));

        $invitee = $issued->invitation->user;
        expect($invitee->status)->toBe(UserStatus::Invited)
            ->and($invitee->password)->toBeNull()
            ->and($invitee->belongsToOrganization($owner->organization))->toBeTrue()
            ->and($invitee->branch_id)->toBe($branch->id)
            ->and($issued->invitation->token_hash)->toBe(Invitation::hashToken($issued->token))
            ->and($issued->invitation->expires_at->equalTo(now()->addDays(7)))->toBeTrue()
            ->and(sms()->lastMessageTo('+218921112233'))->toContain("/merchant/invitations/{$issued->token}")
            ->and(AuditEntry::query()->where('event', AuditEvent::UserInvited->value)->count())->toBe(1);
    });

    it('re-sends to a still-invited user and retires the old link', function () use ($invitation): void {
        $manager = staffMember(BankRole::Manager);
        $first = InviteUser::run($manager, $invitation(BankRole::ActivationOfficer));
        $second = InviteUser::run($manager, $invitation(BankRole::CollectionOfficer));

        expect($second->invitation->user->is($first->invitation->user))->toBeTrue()
            ->and($first->invitation->refresh()->isUsable(now()))->toBeFalse()
            ->and($second->invitation->role)->toBe(BankRole::CollectionOfficer->roleName());
    });

    it('refuses a number that already belongs to an account', function () use ($invitation): void {
        $manager = staffMember(TayserRole::GeneralManager);
        User::factory()->create(['phone' => '+218921112233']);

        expect(fn () => InviteUser::run($manager, $invitation(TayserRole::Support)))
            ->toThrow(InvitationNotAllowed::class, 'identity.invitation.phone_taken');
    });

    it('refuses roles of another portal and owner invitations by branch managers', function () use ($invitation): void {
        $owner = staffMember(MerchantRole::Owner);
        $branch = Branch::factory()->for($owner->organization)->create();
        $manager = staffMember(MerchantRole::BranchManager, branch: $branch);

        expect(fn () => InviteUser::run($owner, $invitation(BankRole::Manager)))->toThrow(InvitationNotAllowed::class, 'role_out_of_reach')
            ->and(fn () => InviteUser::run($manager, $invitation(MerchantRole::Owner)))->toThrow(InvitationNotAllowed::class, 'role_out_of_reach');
    });

    it('keeps merchant branch staff inside the inviter\'s merchant and branch', function () use ($invitation): void {
        $owner = staffMember(MerchantRole::Owner);
        $mine = Branch::factory()->for($owner->organization)->create();
        $sibling = Branch::factory()->for($owner->organization)->create();
        $foreign = Branch::factory()->create();
        $manager = staffMember(MerchantRole::BranchManager, branch: $mine);

        expect(fn () => InviteUser::run($owner, $invitation(MerchantRole::Seller)))->toThrow(InvitationNotAllowed::class, 'branch_required')
            ->and(fn () => InviteUser::run($owner, $invitation(MerchantRole::Seller, $foreign)))->toThrow(InvitationNotAllowed::class, 'branch_out_of_reach')
            ->and(fn () => InviteUser::run($manager, $invitation(MerchantRole::Seller, $sibling)))->toThrow(InvitationNotAllowed::class, 'branch_out_of_reach')
            ->and(InviteUser::run($manager, $invitation(MerchantRole::Seller, $mine))->invitation->branch_id)->toBe($mine->id);
    });

    it('needs the portal\'s manage-users permission', function () use ($invitation): void {
        $seller = staffMember(MerchantRole::Seller, branch: Branch::factory()->create());

        expect(fn () => InviteUser::run($seller, $invitation(MerchantRole::Seller, $seller->branch)))
            ->toThrow(AuthorizationException::class);
    });

    it('only lets each role invite the roles the specs give it (H1)', function (MerchantRole|BankRole|TayserRole $inviterRole, MerchantRole|BankRole|TayserRole $invited, bool $allowed) use ($invitation): void {
        $inviter = staffMember($inviterRole);
        $branch = $inviter->portal() === Portal::Merchant ? Branch::factory()->for($inviter->organization)->create() : null;

        if ($inviterRole === MerchantRole::BranchManager) {
            $inviter->branch()->associate($branch)->save();
        }

        $attempt = fn () => InviteUser::run($inviter, $invitation($invited, $invited === MerchantRole::Owner ? null : $branch));

        $allowed ? expect($attempt())->toBeInstanceOf(IssuedInvitation::class)
            : expect($attempt)->toThrow(InvitationNotAllowed::class, 'role_out_of_reach');
    })->with([
        'owner → branch manager' => [MerchantRole::Owner, MerchantRole::BranchManager, true],
        'owner → seller' => [MerchantRole::Owner, MerchantRole::Seller, true],
        'owner → owner' => [MerchantRole::Owner, MerchantRole::Owner, false],
        'branch manager → seller' => [MerchantRole::BranchManager, MerchantRole::Seller, true],
        'branch manager → branch manager' => [MerchantRole::BranchManager, MerchantRole::BranchManager, false],
        'bank manager → activation officer' => [BankRole::Manager, BankRole::ActivationOfficer, true],
        'bank manager → collection officer' => [BankRole::Manager, BankRole::CollectionOfficer, true],
        'bank manager → manager' => [BankRole::Manager, BankRole::Manager, false],
        'bank manager → system admin' => [BankRole::Manager, BankRole::SystemAdmin, false],
        'system admin → manager (escalation)' => [BankRole::SystemAdmin, BankRole::Manager, false],
        'system admin → activation officer' => [BankRole::SystemAdmin, BankRole::ActivationOfficer, false],
        'general manager → operations' => [TayserRole::GeneralManager, TayserRole::Operations, true],
        'general manager → general manager' => [TayserRole::GeneralManager, TayserRole::GeneralManager, false],
    ]);

    it('never grants a permission the inviter lacks, for any invitable role', function (): void {
        foreach ([...MerchantRole::cases(), ...BankRole::cases(), ...TayserRole::cases()] as $role) {
            foreach ($role->invitableRoles() as $invited) {
                expect(array_diff(
                    array_map(fn ($permission) => $permission->value, $invited->permissions()),
                    array_map(fn ($permission) => $permission->value, $role->permissions()),
                ))->toBe([], "{$role->roleName()} may invite {$invited->roleName()}");
            }
        }
    });
});
