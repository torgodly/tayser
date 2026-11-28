<?php

declare(strict_types=1);

use App\Actions\Identity\InviteUser;
use App\Data\Identity\StaffInvitation;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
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
        $owner = staffMember(MerchantRole::Owner);
        $branch = Branch::factory()->for($owner->organization)->create();

        $issued = InviteUser::run($owner, $invitation(MerchantRole::Seller, $branch));

        $invitee = $issued->invitation->user;
        expect($invitee->status)->toBe(UserStatus::Invited)
            ->and($invitee->password)->toBeNull()
            ->and($invitee->belongsToOrganization($owner->organization))->toBeTrue()
            ->and($invitee->branch_id)->toBe($branch->id)
            ->and($issued->invitation->token_hash)->toBe(Invitation::hashToken($issued->token))
            ->and($issued->invitation->expires_at->diffInDays(now(), true))->toEqualWithDelta(7, 0.01)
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
});
