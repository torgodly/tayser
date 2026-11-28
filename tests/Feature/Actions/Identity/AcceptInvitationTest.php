<?php

declare(strict_types=1);

use App\Actions\Identity\AcceptInvitation;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\UserStatus;
use App\Exceptions\Identity\InvitationUnavailable;
use App\Models\Invitation;
use Illuminate\Support\Facades\Hash;

describe('handle', function (): void {
    it('activates the invited user with the password and the invited role', function (): void {
        $invitation = Invitation::factory()->create(['role' => MerchantRole::Seller->roleName()]);

        $user = AcceptInvitation::run($invitation, 'a-long-new-password');

        expect($user->status)->toBe(UserStatus::Active)
            ->and(Hash::check('a-long-new-password', (string) $user->password))->toBeTrue()
            ->and($user->staffRole())->toBe(MerchantRole::Seller)
            ->and($user->hasPermissionTo(MerchantPermission::SalesCreate))->toBeTrue()
            ->and($invitation->refresh()->accepted_at)->not->toBeNull();
    });

    it('works once only', function (): void {
        $invitation = Invitation::factory()->create();
        AcceptInvitation::run($invitation, 'a-long-new-password');

        expect(fn () => AcceptInvitation::run($invitation, 'another-password'))->toThrow(InvitationUnavailable::class);
    });

    it('refuses an invitation older than 7 days', function (): void {
        $invitation = Invitation::factory()->create();
        $this->travel(7)->days();

        expect(fn () => AcceptInvitation::run($invitation, 'a-long-new-password'))->toThrow(InvitationUnavailable::class)
            ->and($invitation->user->refresh()->status)->toBe(UserStatus::Invited);
    });

    it('never re-activates an invitee suspended before accepting (H2)', function (): void {
        $invitation = Invitation::factory()->create();
        $invitation->user->forceFill(['status' => UserStatus::Suspended])->save();

        expect(fn () => AcceptInvitation::run($invitation, 'a-long-new-password'))->toThrow(InvitationUnavailable::class)
            ->and($invitation->user->refresh()->status)->toBe(UserStatus::Suspended)
            ->and($invitation->refresh()->accepted_at)->toBeNull();
    });
});
